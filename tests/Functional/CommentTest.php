<?php

namespace App\Tests\Functional;

use App\Entity\Comment;

class CommentTest extends AppWebTestCase
{
    public function testAddThenDeleteAComment(): void
    {
        $this->login();
        $text = 'Commentaire de test ' . uniqid();

        // Ajout (AKISMET_KEY vide : aucune vérification anti-spam, le commentaire est accepté)
        $this->client->request('GET', '/trick/mute-grab/chat');
        $this->client->submitForm('Envoyer', ['comment_add_form[comment]' => $text]);
        $this->assertResponseIsSuccessful();

        $comment = $this->em()->getRepository(Comment::class)->findOneBy(['comment' => $text]);
        $this->assertNotNull($comment, 'Le commentaire doit être enregistré en base');

        // Suppression par son formulaire, avec son jeton
        $page = $this->client->request('GET', '/trick/mute-grab/chat');
        $form = $page->filter('form[action="/comment/' . $comment->getId() . '"]');
        $this->assertCount(1, $form);
        $token = $form->filter('input[name="_token"]')->attr('value');
        $this->client->request('POST', '/comment/' . $comment->getId(), ['_token' => $token]);

        $this->assertNull($this->em()->getRepository(Comment::class)->findOneBy(['comment' => $text]));
    }

    public function testAnonymousVisitorCannotDeleteAComment(): void
    {
        $id = $this->em()->getRepository(Comment::class)->findOneBy([])->getId();

        $this->client->request('POST', '/comment/' . $id, ['_token' => 'x']);

        $this->assertResponseRedirects('/login');
        $this->assertNotNull($this->em()->getRepository(Comment::class)->find($id));
    }
}
