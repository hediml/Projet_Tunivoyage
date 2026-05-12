<?php

namespace App\Service\Messages;

use App\Entity\Forum\Post;
use App\Entity\Forum\PostShare;
use App\Entity\Forum\Reaction;
use App\Entity\Messages\Message;
use App\Entity\Utilisateur\User;
use App\Repository\Messages\MessageRepository;
use App\Service\Forum\ContentFilterService;
use App\Service\Forum\ReactionService;
use App\Service\Shared\MediaPathResolver;
use App\Service\Shared\SocialUploadStorage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class MessagingService
{
    public function __construct(
        private readonly MessageRepository $messageRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly ReactionService $reactionService,
        private readonly SocialUploadStorage $uploadStorage,
        private readonly MediaPathResolver $mediaPathResolver,
        private readonly ContentFilterService $contentFilter,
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
            } elseif ($lastMessage === '' && $hasAttachment) {
                $preview = 'Piece jointe envoyee';
            } elseif ($lastMessage === '') {
                $preview = 'Nouvelle conversation';
            } elseif (mb_strlen($lastMessage) > 45) {
                $preview = mb_substr($lastMessage, 0, 45) . '...';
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
                'preview_prefix' => $previewPrefix,
                'preview_translatable' => $lastMessage !== '',
                'last_message_text' => $lastMessage,
                'last_message_sender_id' => $lastMessageSenderId,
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

            $isAudio = $this->mediaPathResolver->isAudio($attachmentName, $attachmentMimeType);

            if (mb_strlen($attachmentMimeType) > 190) {
                $attachmentMimeType = mb_substr($attachmentMimeType, 0, 190);
            }

            if (mb_strlen($attachmentName) > 250) {
                $attachmentName = mb_substr($attachmentName, 0, 250);
            }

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
                continue;
            }

            $share = new PostShare();
            $share
                ->setPost($post)
                ->setSharedBy($sender)
                ->setSharedWith($receiver)
                ->setMessage($result->getContent() !== '' ? $result->getContent() : null);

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

        $statsMap = $this->reactionService->buildStatsMap(Reaction::TARGET_MESSAGE, $messageIds, $viewer);
        $definitions = $this->reactionService->getDefinitions();

        return array_map(function (array $row) use ($statsMap, $definitions): array {
            $messageId = (int) ($row['id_message'] ?? 0);
            $stats = $statsMap[$messageId] ?? [
                'reaction_counts' => array_fill_keys(array_keys($definitions), 0),
                'current_reaction' => null,
                'reactions_total' => 0,
            ];

            $metadata = json_decode((string) ($row['metadata'] ?? '{}'), true);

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
                'file_is_audio' => $this->mediaPathResolver->isAudio((string) ($row['file_path'] ?? ''), (string) ($row['file_type'] ?? '')),
                'is_voice' => (bool) ($metadata['is_voice'] ?? false),
                'voice_duration' => $metadata['voice_duration'] ?? null,
                'sender_username' => trim((string) ($row['sender_name'] ?? 'Utilisateur')) ?: 'Utilisateur',
                'shared_post_id' => (int) ($row['shared_post_id'] ?? 0),
                'shared_post_username' => trim((string) ($row['shared_post_username'] ?? 'Utilisateur')) ?: 'Utilisateur',
                'shared_post_content' => (string) ($row['shared_post_content'] ?? ''),
                'shared_post_image_path' => (string) ($row['shared_post_image_path'] ?? ''),
                'shared_post_image_url' => $this->mediaPathResolver->publicUrl((string) ($row['shared_post_image_path'] ?? ''), 'posts'),
                'reaction_counts' => $stats['reaction_counts'],
                'current_reaction' => $stats['current_reaction'],
                'reactions_total' => $stats['reactions_total'],
                'delete_url' => '',
                'delete_token' => '',
            ];
        }, $rows);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function buildAdminConversations(): array
    {
        $rows = $this->messageRepository->findAdminConversationSummaryRows();

        return array_map(function (array $row): array {
            return [
                'user_a_id' => (int) ($row['user_a_id'] ?? 0),
                'user_a_name' => trim((string) ($row['user_a_name'] ?? 'Utilisateur')),
                'user_b_id' => (int) ($row['user_b_id'] ?? 0),
                'user_b_name' => trim((string) ($row['user_b_name'] ?? 'Utilisateur')),
                'message_count' => (int) ($row['total_messages'] ?? 0),
                'last_message_at' => (string) ($row['last_created_at'] ?? ''),
                'last_message_preview' => (string) ($row['last_message'] ?? ''),
            ];
        }, $rows);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function buildAdminConversationRows(int $userA, int $userB): array
    {
        $rows = $this->messageRepository->findAdminConversationRows($userA, $userB);

        return array_map(function (array $row): array {
            return [
                'id' => (int) ($row['id_message'] ?? 0),
                'sender_id' => (int) ($row['sender_id'] ?? 0),
                'sender_name' => trim((string) ($row['sender_name'] ?? 'Utilisateur')),
                'content' => (string) ($row['content'] ?? ''),
                'created_at' => (string) ($row['created_at'] ?? ''),
                'file_path' => (string) ($row['file_path'] ?? ''),
            ];
        }, $rows);
    }
}
