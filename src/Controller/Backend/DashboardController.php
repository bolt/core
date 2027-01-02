<?php

declare(strict_types=1);

namespace Bolt\Controller\Backend;

use Bolt\Configuration\Content\ContentType;
use Bolt\Controller\TwigAwareController;
use Bolt\Security\ContentVoter;
use Bolt\Storage\Query;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DashboardController extends TwigAwareController implements BackendZoneInterface
{
    #[Route(path: '/', name: 'bolt_dashboard', methods: [Request::METHOD_GET])]
    public function index(Request $request, Query $query): Response
    {
        $this->denyAccessUnlessGranted('dashboard');

        $amount = (int) $this->config->get('general/records_per_page', 10);
        $page = (int) ($request->get('page') ?? 1);
        $contentTypes = $this->config->get('contenttypes')
            ->where('show_on_dashboard', true)
            ->filter(fn (ContentType $contentType): bool => $this->isGranted(ContentVoter::CONTENT_MENU_LISTING, $contentType))
            ->keys()
            ->implode(',');
        $filter = strip_tags((string) $this->getFromRequest($request, 'filter', ''));

        $pager = $this->createPager($request, $query, $contentTypes, $amount, '-modifiedAt');
        $nbPages = $pager->getNbPages();

        if ($page > $nbPages) {
            return $this->redirectToRoute('bolt_dashboard');
        }

        $records = $pager->setCurrentPage($page);

        return $this->render('@bolt/pages/dashboard.html.twig', [
            'records' => $records,
            'filter_value' => $filter,
        ]);
    }
}
