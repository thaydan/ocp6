<?php

namespace App\Controller;

use App\Entity\Comment;
use App\Service\Referer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class CommentController extends AbstractController
{
    #[IsGranted("ROLE_USER")]
    #[Route("/comment/{id}", name: "comment_delete", methods: ["POST"])]
    public function delete(Request $request, Comment $comment, Referer $referer, EntityManagerInterface $entityManager): Response
    {
        if($comment->getUser() != $this->getUser()) {
            return $this->redirectToRoute('home');
        }
        if ($this->isCsrfTokenValid('delete'.$comment->getId(), (string) $request->request->get('_token'))) {
            $entityManager->remove($comment);
            $entityManager->flush();
        }
        return $referer->setAndGo();
    }
}
