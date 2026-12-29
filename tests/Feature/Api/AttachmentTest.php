<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Passport\Passport;
use Tests\TestCase;

class AttachmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_upload_checks(): void
    {
        Storage::fake('s3');
        config(['filesystems.attachments' => 's3']);

        $user = User::factory()->create();
        $task = $user->projects()->create(['name' => 'P'])
            ->tasks()->create(['title' => 'T', 'status' => 'Pending']);
        $url = "/api/tasks/{$task->id}/attachments";
        Passport::actingAs($user, ['*']);

        $this->postJson($url, ['file' => UploadedFile::fake()->create('a.pdf', 100, 'application/pdf')])
            ->assertCreated();

        // Too big
        $this->postJson($url, ['file' => UploadedFile::fake()->create('b.pdf', 6000, 'application/pdf')])
            ->assertUnprocessable();

        // A PHP script renamed to .pdf (a real file, so its contents are checked)
        $path = tempnam(sys_get_temp_dir(), 'x');
        file_put_contents($path, '<?php echo "hi";');
        $this->postJson($url, ['file' => new UploadedFile($path, 'c.pdf', null, null, true)])
            ->assertUnprocessable();

        // Another user cannot upload
        Passport::actingAs(User::factory()->create(), ['*']);
        $this->postJson($url, ['file' => UploadedFile::fake()->create('d.pdf', 1, 'application/pdf')])
            ->assertNotFound();
    }
}