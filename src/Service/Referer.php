<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\Matcher\UrlMatcher;

class Referer
{
    private Request $request;
    private $requestSession;
    private $router;


    public function __construct(RequestStack $requestStack, UrlGeneratorInterface $router)
    {
        $this->request = $requestStack->getCurrentRequest();
        $this->requestSession = $this->request->getSession();
        $this->router = $router;
    }

    public function set()
    {
        $referer = (string) $this->request->headers->get('referer');
        $baseURL = $this->request->getSchemeAndHttpHost();

        // Seule une page de ce site est retenue : jamais de redirection vers un site extérieur
        if ($referer === '' || !str_starts_with($referer, $baseURL . '/')) {
            return null;
        }

        $refererPath = substr($referer, strlen($baseURL));
        $loginPath = $this->router->generate('app_login');

        if ($refererPath != $loginPath) {
            return $this->requestSession->set('referer', $referer);
        }

        return null;
    }

    public function get()
    {
        return $this->requestSession->get('referer');
    }

    public function goTo()
    {
        if ($this->get()) {
            return new RedirectResponse($this->get());
        }
        return new RedirectResponse($this->router->generate('home'));
    }

    public function setAndGo()
    {
        $this->set();
        return $this->goTo();
    }
}