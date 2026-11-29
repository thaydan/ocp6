<?php

namespace App\Tests\Service;

use App\Entity\Comment;
use App\Entity\User;
use App\Service\SpamChecker;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

class SpamCheckerTest extends TestCase
{
    private array $logs = [];
    private int $httpCalls = 0;

    private function checker(callable $httpHandler, string $key): SpamChecker
    {
        $stack = new RequestStack();
        $stack->push(Request::create('https://ocp6.example.test/trick/mute-grab'));

        $user = (new User())->setEmail('demo@demo')->setFirstName('Demo')->setLastName('User');
        $security = $this->createStub(Security::class);
        $security->method('getUser')->willReturn($user);

        $logger = new class($this->logs) extends AbstractLogger {
            public function __construct(private array &$logs) {}
            public function log($level, \Stringable|string $message, array $context = []): void
            {
                $this->logs[] = [$level, $message];
            }
        };

        $client = new MockHttpClient(function (...$args) use ($httpHandler) {
            ++$this->httpCalls;

            return $httpHandler(...$args);
        });

        return new SpamChecker($stack, $client, $security, $logger, $key);
    }

    private function comment(): Comment
    {
        return (new Comment())->setComment('Un commentaire')->setCreatedAt(new \DateTimeImmutable());
    }

    public function testEmptyKeyAcceptsWithoutCallingAkismet(): void
    {
        $checker = $this->checker(fn () => new MockResponse('true'), '');

        $this->assertSame(0, $checker->getSpamScore($this->comment()));
        $this->assertSame(0, $this->httpCalls);
    }

    public function testNetworkFailureAcceptsTheCommentAndLogsIt(): void
    {
        $checker = $this->checker(fn () => throw new TransportException('réseau coupé'), 'cle');

        $this->assertSame(0, $checker->getSpamScore($this->comment()));
        $this->assertCount(1, $this->logs);
        $this->assertSame('warning', $this->logs[0][0]);
    }

    public function testAkismetErrorStatusAcceptsTheComment(): void
    {
        $checker = $this->checker(fn () => new MockResponse('invalid', ['http_code' => 401]), 'mauvaise-cle');

        $this->assertSame(0, $checker->getSpamScore($this->comment()));
        $this->assertCount(1, $this->logs);
    }

    public function testDebugHelpHeaderAcceptsTheComment(): void
    {
        $checker = $this->checker(fn () => new MockResponse('invalid', ['response_headers' => ['x-akismet-debug-help' => 'clé refusée']]), 'cle');

        $this->assertSame(0, $checker->getSpamScore($this->comment()));
        $this->assertCount(1, $this->logs);
    }

    public function testSpamAnswerGivesScoreOne(): void
    {
        $checker = $this->checker(fn () => new MockResponse('true'), 'cle');

        $this->assertSame(1, $checker->getSpamScore($this->comment()));
        $this->assertSame([], $this->logs);
    }

    public function testHamAnswerGivesScoreZero(): void
    {
        $checker = $this->checker(fn () => new MockResponse('false'), 'cle');

        $this->assertSame(0, $checker->getSpamScore($this->comment()));
    }

    public function testDiscardGivesScoreTwo(): void
    {
        $checker = $this->checker(fn () => new MockResponse('true', ['response_headers' => ['x-akismet-pro-tip' => 'discard']]), 'cle');

        $this->assertSame(2, $checker->getSpamScore($this->comment()));
    }

    public function testAkismetIsCalledOnTheSiteHostNotALocalAddress(): void
    {
        $body = null;
        $checker = $this->checker(function ($method, $url, $options) use (&$body) {
            $body = $options['body'];

            return new MockResponse('false');
        }, 'cle');
        $checker->getSpamScore($this->comment());

        $this->assertStringContainsString('blog=' . urlencode('https://ocp6.example.test'), $body);
    }
}
