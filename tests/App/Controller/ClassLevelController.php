<?php

declare(strict_types=1);

namespace Ecourty\MarkdownNegotiationBundle\Tests\App\Controller;

use Ecourty\MarkdownNegotiationBundle\Attribute\Markdown;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Markdown]
final class ClassLevelController extends AbstractController
{
    #[Route('/class/included')]
    public function included(): Response
    {
        return $this->render('mapped.html.twig');
    }

    #[Route('/class/excluded')]
    #[Markdown(enabled: false)]
    public function excluded(): Response
    {
        return $this->render('mapped.html.twig');
    }
}
