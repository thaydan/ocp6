<?php

namespace App\Service;

use App\Entity\Comment;
use App\Entity\User;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Demande à Akismet si un commentaire est un spam.
 *
 * Akismet est une aide, pas une condition au bon fonctionnement du site : sans clé
 * (AKISMET_KEY vide) ou si Akismet ne répond pas, le commentaire est accepté
 * (score 0) et l'incident est écrit dans les logs, au lieu de faire planter la page.
 */
class SpamChecker
{
    private const TIMEOUT_SECONDS = 5;

    public function __construct(
        private RequestStack $requestStack,
        private HttpClientInterface $client,
        private Security $security,
        private LoggerInterface $logger,
        private string $akismetKey = '',
    ) {
    }

    /**
     * @return int Spam score: 0: not spam (ou vérification impossible), 1: maybe spam, 2: blatant spam
     */
    public function getSpamScore(Comment $comment): int
    {
        $request = $this->requestStack->getCurrentRequest();
        $user = $this->security->getUser();

        if ('' === trim($this->akismetKey) || null === $request || !$user instanceof User) {
            return 0;
        }

        try {
            $response = $this->client->request(
                'POST',
                sprintf('https://%s.rest.akismet.com/1.1/comment-check', $this->akismetKey),
                [
                    'timeout' => self::TIMEOUT_SECONDS,
                    'max_duration' => self::TIMEOUT_SECONDS,
                    'body' => [
                        'user_ip' => $request->getClientIp(),
                        'user_agent' => $request->headers->get('user-agent'),
                        'referrer' => $request->headers->get('referer'),
                        'permalink' => $request->getUri(),
                        'blog' => $request->getSchemeAndHttpHost(),
                        'comment_type' => 'comment',
                        'comment_author' => trim($user->getFirstName() . ' ' . $user->getLastName()),
                        'comment_author_email' => $user->getEmail(),
                        'comment_content' => $comment->getComment(),
                        'comment_date_gmt' => $comment->getCreatedAt()->format('c'),
                        'blog_lang' => 'fr',
                        'blog_charset' => 'UTF-8',
                    ],
                ]
            );

            $headers = $response->getHeaders();
            if ('discard' === ($headers['x-akismet-pro-tip'][0] ?? '')) {
                return 2;
            }

            $content = $response->getContent();
            if (isset($headers['x-akismet-debug-help'][0])) {
                throw new \RuntimeException(sprintf('%s (%s)', $content, $headers['x-akismet-debug-help'][0]));
            }

            return 'true' === $content ? 1 : 0;
        } catch (\Throwable $e) {
            $this->logger->warning('Akismet indisponible, commentaire accepté sans vérification anti-spam : {message}', [
                'message' => $e->getMessage(),
            ]);

            return 0;
        }
    }
}
