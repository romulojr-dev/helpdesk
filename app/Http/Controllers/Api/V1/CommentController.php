<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Tickets\ReplyToTicket;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreCommentRequest;
use App\Http\Resources\Api\V1\CommentResource;
use App\Models\Ticket;
use App\Models\User;

/**
 * @group Replies
 */
class CommentController extends Controller
{
    /**
     * Reply to a ticket
     *
     * Staff replies move an open ticket to pending. A customer reply moves a
     * pending or resolved ticket back to open. Closed tickets take no replies.
     *
     * @urlParam ticket_id integer required The ticket number. Example: 1
     *
     * @apiResource App\Http\Resources\Api\V1\CommentResource status=201
     *
     * @apiResourceModel App\Models\Comment with=author
     *
     * @response 403 scenario="Closed ticket" {"message": "This action is unauthorized."}
     */
    public function store(StoreCommentRequest $request, Ticket $ticket, ReplyToTicket $replyToTicket): CommentResource
    {
        /** @var User $user */
        $user = $request->user();

        $comment = $replyToTicket->handle($ticket, $user, $request->string('body')->value());

        return new CommentResource($comment->load('author'));
    }
}
