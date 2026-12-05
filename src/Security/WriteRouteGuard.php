<?php

declare(strict_types=1);

namespace App\Security;

use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

/**
 * Legacy routes that change data but answer a plain GET: deletes, approvals,
 * status toggles, "new" (creates a draft), inline updates. Anything that
 * loads the URL ran the write: a browser prefetch, a crawler with a session,
 * or an <img src> on another site while the user is logged in.
 *
 * These routes now run only when the request carries the `write_guard` CSRF
 * token, so a bare URL does nothing:
 *  - jQuery AJAX calls send it as the X-CSRF-Token header; base.html.twig
 *    adds the header to every same-origin request;
 *  - plain links to these routes are turned by base.html.twig into a POST
 *    with the token in `_token` when clicked.
 * The controllers are unchanged: they still read the same route and query
 * parameters.
 *
 * Routes that render a page (invoice edit) or only write after a submitted
 * Symfony form (which has its own CSRF token) are not listed.
 */
final class WriteRouteGuard implements EventSubscriberInterface
{
    public const TOKEN_ID = 'write_guard';
    public const HEADER = 'X-CSRF-Token';

    public const ROUTES = [
        'account_sales_business_approve', // /accounting/business/{id}/business-payment-approve
        'account_sales_business_due', // /accounting/business/{sales}/sales-receive
        'business_android_sales_delete', // /business/{id}/android/sales-delete
        'business_android_sales_process', // /business/{id}/android/sales-process
        'business_area_delete', // /business/area/{id}/delete
        'business_area_status', // /business/area/{id}/status
        'business_brand_delete', // /business/brand/{id}/delete
        'business_brand_status', // /business/brand/{id}/status
        'business_category_delete', // /business/category/{id}/delete
        'business_category_sorted', // /business/category/category-sorted
        'business_courier_delete', // /business/courier/{id}/delete
        'business_courier_status', // /business/courier/{id}/status
        'business_damage_approved', // /business/damage/{id}/approved
        'business_damage_delete', // /business/damage/{id}/delete
        'business_distribution_return_approved', // /business/distribution-return/{id}/approved
        'business_distribution_return_delete', // /business/distribution-return/{id}/delete
        'business_fuelstation_delete', // /business/fuelpump/{id}/delete
        'business_fuelstation_item_approve', // /business/fuelpump/{id}/item-approve
        'business_fuelstation_item_delete', // /business/fuelpump/{id}/item-delete
        'business_fuelstation_item_update', // /business/fuelpump/{id}/item-batch-update
        'business_fuelstation_new', // /business/fuelpump/new
        'business_group_approved', // /business/group/invoice/approved
        'business_group_revised', // /business/group/invoice/revised
        'business_invoice_approved', // /business/invoice/{id}/invoice-approved
        'business_invoice_commission_process', // /business/invoice/commission-process
        'business_invoice_customer_update', // /business/invoice/invoice-customer-update
        'business_invoice_customermobile_update', // /business/invoice/invoice-customer-mobile-update
        'business_invoice_delete', // /business/invoice/{id}/delete
        'business_invoice_distribution_delete', // /business/distributor-invoice/{invoice}/{id}/distribution-delete
        'business_invoice_distribution_return_item_delete', // /business/distributor-invoice/{invoice}/{id}/return-item-delete
        'business_invoice_distributor_approve', // /business/distributor-invoice/{id}/approve
        'business_invoice_distributor_ledger_delete', // /business/distributor-invoice/{invoice}/{id}/delete-ledger
        'business_invoice_empty_delete', // /business/invoice/delete/empty-invoice
        'business_invoice_new', // /business/invoice/new
        'business_invoice_particular_barcode', // /business/invoice/invoice-particular-barcode
        'business_invoice_particular_delete', // /business/invoice/{invoice}/{id}/particular-delete
        'business_invoice_received', // /business/invoice/{id}/invoice-received
        'business_invoice_return_approved', // /business/invoice-return/{id}/approved
        'business_invoice_return_delete', // /business/invoice-return/{id}/delete
        'business_invoice_returned', // /business/invoice/{id}/invoice-returned
        'business_item_batchitem_update', // /business/invoice/{id}/item-batch-update
        'business_item_wearhouse_update', // /business/invoice/{id}/item-wearhouse-update
        'business_itemimporter_delete', // /business/item-import/{id}/delete
        'business_itemimporter_migration', // /business/item-import/{id}/data-migration
        'business_marketing_delete', // /business/marketing/{id}/delete
        'business_marketing_status', // /business/marketing/{id}/status
        'business_pre_production_delete', // /business/product-production/{particular}/{id}/delete
        'business_production_approve', // /business/product-production/{id}/approve
        'business_purchase_approved', // /business/purchase/{id}/invoice-approved
        'business_purchase_delete', // /business/purchase/{id}/delete
        'business_purchase_item_approve', // /business/purchase/{id}/item-approve
        'business_purchase_new', // /business/purchase/new
        'business_purchase_particular_barcode', // /business/purchase/purchase-particular-barcode
        'business_purchase_particular_delete', // /business/purchase/{invoice}/{id}/particular-delete
        'business_purchase_return_delete', // /business/purchase-return/{id}/delete
        'business_purchase_reverse', // /business/reverse/{id}/purchase
        'business_sales_reverse', // /business/reverse/{id}/sales
        'business_stock_adjustment_approved', // /business/stock-adjustment/{id}/approved
        'business_stock_adjustment_delete', // /business/stock-adjustment/{id}/delete
        'business_stock_delete', // /business/stock/{id}/delete
        'business_stock_inline', // /business/stock/inline-update
        'business_stock_migration', // /business/{id}/copy-stock-migration
        'business_stock_status', // /business/stock/{id}/status
        'business_store_delete', // /business/store/{id}/delete
        'business_store_ledger_delete', // /business/store-ledger/{id}/delete
        'business_store_ledger_status', // /business/store-ledger/{id}/status
        'business_store_status', // /business/store/{id}/status
        'business_transfer_approve', // /business/stock-transfer/{id}/particular-approve
        'business_transfer_delete', // /business/stock-transfer/{id}/particular-delete
        'business_transfer_reverse', // /business/stock-transfer/{id}/reverse
        'business_vendor_delete', // /business/vendor/{id}/delete
        'business_vendor_status', // /business/vendor/{id}/status
        'business_vendor_stock_approved', // /business/vendor-stock/{id}/invoice-approved
        'business_vendor_stock_delete', // /business/vendor-stock/{id}/delete
        'business_vendor_stock_inline', // /business/vendor-stock/inline-update
        'business_vendor_stock_item_approve', // /business/vendor-stock/{id}/item-approve
        'business_vendor_stock_new', // /business/vendor-stock/new
        'business_vendor_stock_particular_delete', // /business/vendor-stock/{invoice}/{id}/particular-delete
        'business_vendor_stock_purchase_process', // /business/vendor-stock/{id}/purchase-process
        'business_wearhouse_delete', // /business/wear-house/{id}/delete
    ];

    public function __construct(
        private readonly CsrfTokenManagerInterface $csrf,
        private readonly RouterInterface $router,
        private readonly CacheItemPoolInterface $cacheApp,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        // After the router (32) and the firewall (8): the route is known and
        // the session is open. Before the controller and its entity lookups.
        return [KernelEvents::REQUEST => [['onKernelRequest', 0]]];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!in_array($request->attributes->get('_route'), self::ROUTES, true)) {
            return;
        }
        if ($this->hasValidToken($request)) {
            return;
        }

        if ($request->isXmlHttpRequest()) {
            $event->setResponse(new Response('This action needs a fresh page. Please reload the page and try again.', Response::HTTP_FORBIDDEN));
            return;
        }
        $session = $request->hasSession() ? $request->getSession() : null;
        if ($session instanceof FlashBagAwareSessionInterface) {
            $session->getFlashBag()->add('notice', 'Please use the button on the page for this action');
        }
        $event->setResponse(new RedirectResponse($this->backUrl($request)));
    }

    private function hasValidToken(Request $request): bool
    {
        $token = $request->headers->get(self::HEADER);
        if ($token === null && $request->isMethod('POST')) {
            $token = $request->request->get('_token');
        }

        return is_string($token) && $token !== ''
            && $this->csrf->isTokenValid(new CsrfToken(self::TOKEN_ID, $token));
    }

    /** The page the user came from when it is on this site, else the home page. */
    private function backUrl(Request $request): string
    {
        $referer = (string) $request->headers->get('referer');
        if ($referer !== '' && parse_url($referer, PHP_URL_HOST) === $request->getHost()
            && parse_url($referer, PHP_URL_PATH) !== $request->getPathInfo()) {
            return $referer;
        }

        return $request->getBaseUrl() . '/';
    }

    /**
     * JavaScript regex sources for the guarded paths ({id} -> [^/]+), for the
     * click handler in base.html.twig. Built once per deploy (cache.app is
     * cleared by cache:clear).
     *
     * @return list<string>
     */
    public function pathPatterns(): array
    {
        $item = $this->cacheApp->getItem('write_guard_patterns_' . md5(implode(',', self::ROUTES)));
        if (!$item->isHit()) {
            $routes = $this->router->getRouteCollection();
            $patterns = [];
            foreach (self::ROUTES as $name) {
                $route = $routes->get($name);
                if ($route === null) {
                    continue;
                }
                $parts = preg_split('/\{[^}]+\}/', $route->getPath());
                $patterns[] = implode('[^/]+', array_map(
                    static fn (string $p): string => preg_replace('/[.*+?^${}()|[\]\\\\\/]/', '\\\\$0', $p),
                    $parts,
                ));
            }
            $item->set($patterns);
            $this->cacheApp->save($item);
        }

        return $item->get();
    }
}
