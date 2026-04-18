<?php

namespace App\Service\Messages;

use App\Entity\Forum\Post;
use App\Entity\Forum\PostShare;
use App\Entity\Forum\Reaction;
use App\Entity\Messages\Message;
<<<<<<< HEAD
use App\Entity\Utilisateur\User;
use App\Repository\Messages\MessageRepository;
use App\Service\Forum\ContentFilterService;
=======
use App\Entity\User;
use App\Repository\Messages\MessageRepository;
>>>>>>> origin/HEDI_WEB1
use App\Service\Forum\ReactionService;
use App\Service\Shared\MediaPathResolver;
use App\Service\Shared\SocialUploadStorage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class MessagingService
{
    public function __construct(
        private readonly MessageRepository $messageRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly ReactionService $reactionService,
        private readonly SocialUploadStorage $uploadStorage,
        private readonly MediaPathResolver $mediaPathResolver,
<<<<<<< HEAD
        private readonly ContentFilterService $contentFilter,
=======
>>>>>>> origin/HEDI_WEB1
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function buildConversationList(User $viewer): array
    {
        $rows = $this->messageRepository->findConversationSummaryRows((int) $viewer->getId());

        return array_map(function (array $row): array {
            $lastMessage = trim((string) ($row['last_message'] ?? ''));
<<<<<<< HEAD
            $lastMessageSenderId = (int) ($row['last_message_sender_id'] ?? 0);
            $sharedPostId = (int) ($row['last_shared_post_id'] ?? 0);
            $lastFilePath = trim((string) ($row['last_message_file_path'] ?? ''));
            $lastFileType = trim((string) ($row['last_message_file_type'] ?? ''));
            $metadata = json_decode((string) ($row['last_message_metadata'] ?? '{}'), true);
            $hasAttachment = $lastFilePath !== '';
            $hasAudioAttachment = $this->mediaPathResolver->isAudio($lastFilePath, $lastFileType);
            $isVoice = (bool) ($metadata['is_voice'] ?? false);
            $previewPrefix = '';

            if ($sharedPostId > 0) {
                $previewPrefix = $lastMessage !== '' ? 'Post partage: ' : '';
                $preview = $lastMessage !== '' ? $previewPrefix . $lastMessage : 'Publication partagee';
            } elseif ($isVoice) {
                $preview = 'Message vocal';
            } elseif ($lastMessage === '' && $hasAudioAttachment) {
                $preview = 'Message vocal';
=======
            $sharedPostId = (int) ($row['last_shared_post_id'] ?? 0);
            $hasAttachment = trim((string) ($row['last_message_file_path'] ?? '')) !== '';

            if ($sharedPostId > 0) {
                $preview = $lastMessage !== '' ? 'Post partage: '.$lastMessage : 'Publication partagee';
>>>>>>> origin/HEDI_WEB1
            } elseif ($lastMessage === '' && $hasAttachment) {
                $preview = 'Piece jointe envoyee';
            } elseif ($lastMessage === '') {
                $preview = 'Nouvelle conversation';
            } elseif (mb_strlen($lastMessage) > 45) {
<<<<<<< HEAD
                $preview = mb_substr($lastMessage, 0, 45) . '...';
=======
                $preview = mb_substr($lastMessage, 0, 45).'...';
>>>>>>> origin/HEDI_WEB1
            } else {
                $preview = $lastMessage;
            }

            $timestamp = strtotime((string) ($row['last_created_at'] ?? ''));
            $timeLabel = '';
            if (false !== $timestamp) {
                $timeLabel = date('Y-m-d', $timestamp) === date('Y-m-d')
                    ? date('H:i', $timestamp)
                    : date('d/m', $timestamp);
            }

            return [
                'other_user_id' => (int) ($row['other_user_id'] ?? 0),
                'other_user_name' => trim((string) ($row['other_user_name'] ?? 'Utilisateur')) ?: 'Utilisateur',
                'preview' => $preview,
<<<<<<< HEAD
                'preview_prefix' => $previewPrefix,
                'preview_translatable' => $lastMessage !== '',
                'last_message_text' => $lastMessage,
                'last_message_sender_id' => $lastMessageSenderId,
=======
>>>>>>> origin/HEDI_WEB1
                'time_label' => $timeLabel,
                'unread_count' => (int) ($row['unread_count'] ?? 0),
            ];
        }, $rows);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function buildChat(User $viewer, User $otherUser): array
    {
        $this->messageRepository->markConversationAsRead((int) $viewer->getId(), (int) $otherUser->getId());

        return $this->buildMessagePayloads(
            $this->messageRepository->findConversationRows((int) $viewer->getId(), (int) $otherUser->getId()),
            $viewer
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function syncConversation(User $viewer, User $otherUser, int $lastId): array
    {
        return $this->buildMessagePayloads(
            $this->messageRepository->findConversationRows((int) $viewer->getId(), (int) $otherUser->getId(), $lastId),
            $viewer
        );
    }

    public function sendMessage(
        User $sender,
        User $receiver,
        ?string $content = null,
        ?UploadedFile $attachment = null,
        ?Post $sharedPost = null,
        bool $flush = true,
    ): Message|string {
        if (!$sender->getId() || !$receiver->getId() || (int) $sender->getId() === (int) $receiver->getId()) {
            return 'Destinataire invalide.';
        }

        $cleanContent = trim(strip_tags((string) $content));
<<<<<<< HEAD
        if ($cleanContent !== '') {
            $filterResult = $this->contentFilter->filterContent($cleanContent);
            if (($filterResult['action'] ?? null) === 'block') {
                return 'Contenu inapproprie detecte. Veuillez modifier votre message.';
            }

            if (($filterResult['action'] ?? null) === 'replace') {
                $cleanContent = (string) ($filterResult['filteredContent'] ?? $cleanContent);
            }
        }

        if ($cleanContent === '' && !$attachment instanceof UploadedFile && !$sharedPost instanceof Post) {
            return 'Il faut taper au minimum un seul caractere ou joindre un fichier.';
=======
        if ('' === $cleanContent && !$attachment instanceof UploadedFile && !$sharedPost instanceof Post) {
            return 'Le message ne peut pas etre vide.';
>>>>>>> origin/HEDI_WEB1
        }

        if (mb_strlen($cleanContent) > 1000) {
            return 'Le message ne doit pas depasser 1000 caracteres.';
        }

        $message = new Message();
        $message
            ->setSender($sender)
            ->setReceiver($receiver)
            ->setContent($cleanContent)
            ->setIsRead(false)
            ->setSharedPost($sharedPost);

        if ($attachment instanceof UploadedFile) {
            $attachmentMimeType = trim((string) ($attachment->getMimeType() ?: $attachment->getClientMimeType() ?: ''));
            $attachmentName = trim(str_replace("\0", '', (string) $attachment->getClientOriginalName()));
            if ($attachmentName === '') {
                $attachmentName = basename((string) $attachment->getPathname());
            }

<<<<<<< HEAD
            $isAudio = $this->mediaPathResolver->isAudio($attachmentName, $attachmentMimeType);

=======
>>>>>>> origin/HEDI_WEB1
            if (mb_strlen($attachmentMimeType) > 190) {
                $attachmentMimeType = mb_substr($attachmentMimeType, 0, 190);
            }

            if (mb_strlen($attachmentName) > 250) {
                $attachmentName = mb_substr($attachmentName, 0, 250);
            }

<<<<<<< HEAD
            $storedPath = $this->uploadStorage->store($attachment, 'messages');

            $message
                ->setFilePath($storedPath)
                ->setFileType($attachmentMimeType !== '' ? $attachmentMimeType : null)
                ->setFileName($attachmentName !== '' ? $attachmentName : null);

            if ($isAudio) {
                $message->setMetadata([
                    'is_voice' => true,
                    'original_name' => $attachmentName,
                ]);
            }
=======
            $message
                ->setFilePath($this->uploadStorage->store($attachment, 'messages'))
                ->setFileType($attachmentMimeType !== '' ? $attachmentMimeType : null)
                ->setFileName($attachmentName !== '' ? $attachmentName : null);
>>>>>>> origin/HEDI_WEB1
        }

        $this->entityManager->persist($message);
        if ($flush) {
            $this->entityManager->flush();
        }

        return $message;
    }

    /**
     * @param User[] $receivers
     *
     * @return array{sharedCount: int, errors: array<int, string>}
     */
    public function sharePost(Post $post, User $sender, array $receivers, ?string $note = null): array
    {
        $sharedCount = 0;
        $errors = [];
        $seenIds = [];

        foreach ($receivers as $receiver) {
            if (!$receiver instanceof User || !$receiver->getId()) {
                $errors[] = 'Un destinataire selectionne est introuvable.';
<<<<<<< HEAD
=======

>>>>>>> origin/HEDI_WEB1
                continue;
            }

            $receiverId = (int) $receiver->getId();
            if (isset($seenIds[$receiverId])) {
                continue;
            }
            $seenIds[$receiverId] = true;

            $result = $this->sendMessage($sender, $receiver, $note, null, $post, false);
            if (!$result instanceof Message) {
                $errors[] = (string) $result;
<<<<<<< HEAD
=======

>>>>>>> origin/HEDI_WEB1
                continue;
            }

            $share = new PostShare();
            $share
                ->setPost($post)
                ->setSharedBy($sender)
                ->setSharedWith($receiver)
<<<<<<< HEAD
                ->setMessage($result->getContent() !== '' ? $result->getContent() : null);
=======
                ->setMessage($note);
>>>>>>> origin/HEDI_WEB1

            $this->entityManager->persist($share);
            ++$sharedCount;
        }

        if ($sharedCount > 0) {
            $this->entityManager->flush();
        }

        return [
            'sharedCount' => $sharedCount,
            'errors' => array_values(array_unique(array_filter($errors))),
        ];
    }

<<<<<<< HEAD
=======
    /**
     * @return array{reaction_counts: array<string, int>, current_reaction: ?string, reactions_total: int}|string
     */
>>>>>>> origin/HEDI_WEB1
    public function reactToMessage(Message $message, User $user, string $reactionType): array|string
    {
        return $this->reactionService->toggle(Reaction::TARGET_MESSAGE, (int) $message->getId(), $user, $reactionType);
    }

    public function deleteMessage(Message $message): void
    {
        $this->reactionService->deleteTargets(Reaction::TARGET_MESSAGE, [(int) $message->getId()]);
        $this->uploadStorage->remove($message->getFilePath(), 'messages');
        $this->entityManager->remove($message);
        $this->entityManager->flush();
    }

    /**
<<<<<<< HEAD
=======
     * @return array<int, array<string, mixed>>
     */
    public function buildAdminMessages(): array
    {
        return array_map(function (array $row): array {
            $content = trim((string) ($row['content'] ?? ''));
            if ($content === '' && (int) ($row['shared_post_id'] ?? 0) > 0) {
                $content = 'Publication partagee';
            } elseif ($content === '' && trim((string) ($row['file_path'] ?? '')) !== '') {
                $content = 'Piece jointe envoyee';
            }

            return [
                'id' => (int) ($row['id_message'] ?? 0),
                'sender_name' => trim((string) ($row['sender_name'] ?? 'Inconnu')) ?: 'Inconnu',
                'receiver_name' => trim((string) ($row['receiver_name'] ?? 'Inconnu')) ?: 'Inconnu',
                'content' => $content,
                'created_at' => (string) ($row['created_at'] ?? ''),
            ];
        }, $this->messageRepository->findAllForAdminRows());
    }

    /**
>>>>>>> origin/HEDI_WEB1
     * @param array<int, array<string, mixed>> $rows
     *
     * @return array<int, array<string, mixed>>
     */
    private function buildMessagePayloads(array $rows, User $viewer): array
    {
        $messageIds = array_values(array_filter(array_map(
            static fn (array $row): int => (int) ($row['id_message'] ?? 0),
            $rows
        )));
<<<<<<< HEAD

=======
>>>>>>> origin/HEDI_WEB1
        $statsMap = $this->reactionService->buildStatsMap(Reaction::TARGET_MESSAGE, $messageIds, $viewer);
        $definitions = $this->reactionService->getDefinitions();

        return array_map(function (array $row) use ($statsMap, $definitions): array {
            $messageId = (int) ($row['id_message'] ?? 0);
            $stats = $statsMap[$messageId] ?? [
                'reaction_counts' => array_fill_keys(array_keys($definitions), 0),
                'current_reaction' => null,
                'reactions_total' => 0,
            ];

<<<<<<< HEAD
            $metadata = json_decode((string) ($row['metadata'] ?? '{}'), true);

=======
>>>>>>> origin/HEDI_WEB1
            return [
                'id_message' => $messageId,
                'sender_id' => (int) ($row['sender_id'] ?? 0),
                'receiver_id' => (int) ($row['receiver_id'] ?? 0),
                'content' => (string) ($row['content'] ?? ''),
                'created_at' => (string) ($row['created_at'] ?? ''),
                'file_path' => (string) ($row['file_path'] ?? ''),
                'file_type' => (string) ($row['file_type'] ?? ''),
                'file_name' => (string) ($row['file_name'] ?? ''),
                'file_url' => $this->mediaPathResolver->publicUrl((string) ($row['file_path'] ?? ''), 'messages'),
                'file_is_image' => $this->mediaPathResolver->isImage((string) ($row['file_path'] ?? ''), (string) ($row['file_type'] ?? '')),
<<<<<<< HEAD
                'file_is_audio' => $this->mediaPathResolver->isAudio((string) ($row['file_path'] ?? ''), (string) ($row['file_type'] ?? '')),
                'is_voice' => (bool) ($metadata['is_voice'] ?? false),
                'voice_duration' => $metadata['voice_duration'] ?? null,
=======
>>>>>>> origin/HEDI_WEB1
                'sender_username' => trim((string) ($row['sender_name'] ?? 'Utilisateur')) ?: 'Utilisateur',
                'shared_post_id' => (int) ($row['shared_post_id'] ?? 0),
                'shared_post_username' => trim((string) ($row['shared_post_username'] ?? 'Utilisateur')) ?: 'Utilisateur',
                'shared_post_content' => (string) ($row['shared_post_content'] ?? ''),
                'shared_post_image_path' => (string) ($row['shared_post_image_path'] ?? ''),
                'shared_post_image_url' => $this->mediaPathResolver->publicUrl((string) ($row['shared_post_image_path'] ?? ''), 'posts'),
                'reaction_counts' => $stats['reaction_counts'],
                'current_reaction' => $stats['current_reaction'],
                'reactions_total' => $stats['reactions_total'],
<<<<<<< HEAD
                'delete_url' => '',
                'delete_token' => '',
=======
>>>>>>> origin/HEDI_WEB1
            ];
        }, $rows);
    }
}
