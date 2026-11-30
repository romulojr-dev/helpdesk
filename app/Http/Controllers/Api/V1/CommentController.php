<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Tickets\ReplyToTicket;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreCommentRequest;
use App\Http\Resources\Api\V1\CommentResource;
use App\Models\Ticket;
use App\Models\User;

class CommentController extends Controller
{
    public function store(StoreCommentRequest $request, Ticket $ticket, ReplyToTicket $replyToTicket): CommentResource
    {
        /** @var User $user */
        $user = $request->user();

        $comment = $replyToTicket->handle($ticket, $user, $request->string('body')->value());

        return new CommentResource($comment->load('author'));
    }
}
