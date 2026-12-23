<?php

namespace App\Http\Controllers\Api;

use App\Models\Project;
use Illuminate\Database\Eloquent\Model;

class ProjectCommentController extends CommentController
{
    protected function resource(string $id): Model
    {
        $project = Project::findOrFail($id);
        $this->authorize('discuss', $project);

        return $project;
    }
}
