<?php

namespace Tests\Unit;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Policies\ProjectPolicy;
use App\Policies\TaskPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// Pure permission rules: models are built in memory, with no database or HTTP.
class AccessRulesTest extends TestCase
{
    private const OWNER = 1;
    private const ADMIN = 2;
    private const ASSIGNEE = 3;
    private const STRANGER = 4;

    private function user(int $id): User
    {
        return (new User)->forceFill(['id' => $id, 'role' => $id === self::ADMIN ? 'admin' : 'user']);
    }

    private function project(): Project
    {
        return (new Project)->forceFill(['user_id' => self::OWNER]);
    }

    public static function roles(): array
    {
        // user, may view the task, may change status, may manage (create/edit/delete)
        return [
            'owner' => [self::OWNER, true, true, true],
            'admin' => [self::ADMIN, true, true, true],
            'assignee' => [self::ASSIGNEE, true, true, false],
            'stranger' => [self::STRANGER, false, false, false],
        ];
    }

    #[DataProvider('roles')]
    public function test_task_permissions(int $id, bool $view, bool $status, bool $manage): void
    {
        $project = $this->project();
        $task = (new Task)->forceFill(['assignee_id' => self::ASSIGNEE])->setRelation('project', $project);
        $user = $this->user($id);
        $policy = new TaskPolicy;

        $this->assertSame($view, $policy->view($user, $task)->allowed());
        $this->assertSame($status, $policy->updateStatus($user, $task)->allowed());
        $this->assertSame($manage, $policy->create($user, $project)->allowed());
        $this->assertSame($manage, $policy->update($user, $task)->allowed());
        $this->assertSame($manage, $policy->delete($user, $task)->allowed());
    }

    public function test_admin_can_edit_but_not_delete_another_users_project(): void
    {
        $policy = new ProjectPolicy;
        $admin = $this->user(self::ADMIN);

        $this->assertTrue($policy->update($admin, $this->project())->allowed());
        $this->assertFalse($policy->delete($admin, $this->project())->allowed());
        $this->assertTrue($policy->delete($this->user(self::OWNER), $this->project())->allowed());
    }
}
