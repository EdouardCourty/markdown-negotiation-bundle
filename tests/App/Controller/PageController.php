<?php

declare(strict_types=1);

namespace Ecourty\MarkdownNegotiationBundle\Tests\App\Controller;

use Ecourty\MarkdownNegotiationBundle\Attribute\Markdown;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PageController extends AbstractController
{
    #[Route('/')]
    #[Markdown]
    public function home(): Response
    {
        return $this->render('mapped.html.twig');
    }

    #[Route('/page', name: 'page_target')]
    #[Markdown]
    public function page(): Response
    {
        return $this->render('page.html.twig');
    }

    #[Route('/article')]
    #[Markdown]
    public function article(): Response
    {
        return $this->render('article.html.twig', ['title' => 'Fish & *Chips*']);
    }

    #[Route('/mapped')]
    #[Markdown]
    public function mapped(): Response
    {
        return $this->render('mapped.html.twig');
    }

    #[Route('/priority')]
    #[Markdown(cache: false)]
    public function priority(): Response
    {
        return $this->render('priority.html.twig');
    }

    #[Route('/plain')]
    public function plain(): Response
    {
        return $this->render('page.html.twig');
    }

    #[Route('/old-page')]
    #[Markdown]
    public function oldPage(): Response
    {
        return $this->redirectToRoute('page_target', ['q' => 'x'], 301);
    }

    #[Route('/redirect')]
    #[Markdown]
    public function redirectPage(): Response
    {
        return new RedirectResponse('/page', 301);
    }

    #[Route('/missing')]
    #[Markdown]
    public function missing(): Response
    {
        return new Response('<main><h1>Nope</h1></main>', 404);
    }

    #[Route('/json')]
    #[Markdown]
    public function jsonPage(): Response
    {
        return new JsonResponse(['ok' => true]);
    }
}
