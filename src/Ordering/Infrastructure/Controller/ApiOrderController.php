<?php

namespace App\Ordering\Infrastructure\Controller;

use App\Catalog\Domain\DishRepository;
use App\Delivery\Domain\DeliveryRepository;
use App\Identity\Domain\User;
use App\Ordering\Application\AddToCart;
use App\Ordering\Application\ApplyPromoCode;
use App\Ordering\Application\CancelOrder;
use App\Ordering\Application\PlaceOrder;
use App\Ordering\Application\ViewCart;
use App\Ordering\Domain\CancellationReason;
use App\Ordering\Domain\Cart;
use App\Ordering\Domain\Order;
use App\Ordering\Domain\OrderAmounts;
use App\Ordering\Domain\OrderLine;
use App\Ordering\Domain\OrderRepository;
use App\Shared\Domain\Money;
use App\Shared\Infrastructure\Api\ApiError;
use App\Shared\Infrastructure\Routing\EntityId;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/**
 * API mobile, partie commande (R15). Aucune règle ici : ce sont les cas d'usage du site.
 * Le téléphone envoie tout son panier ; on le remplit avec AddToCart et ApplyPromoCode, comme le ferait un client du site.
 */
#[Route('/api/v1', stateless: true)]
final class ApiOrderController extends AbstractController
{
    public function __construct(
        private readonly DishRepository $dishes,
        private readonly AddToCart $addToCart,
        private readonly ApplyPromoCode $applyPromoCode,
        private readonly DeliveryRepository $deliveries,
    ) {
    }

    /** Le prix avant de commander. Sans connexion possible, comme le panier du site. */
    #[Route('/panier/calculer', name: 'api_cart_preview', methods: ['POST'])]
    public function preview(Request $request, ViewCart $viewCart): Response
    {
        $this->fillCart($request);
        $cart = $viewCart();

        return $this->json([
            'restaurantId' => $cart->restaurant?->getId(),
            'promoCode' => $cart->promotion ? (string) $cart->promotion->getCode() : null,
            'amounts' => $this->amounts($cart->amounts),
            'missingToReachMinimum' => $cart->missing->cents(),
        ]);
    }

    #[Route('/commandes', name: 'api_order_place', methods: ['POST'])]
    public function place(Request $request, PlaceOrder $placeOrder, #[CurrentUser] User $customer): Response
    {
        $this->fillCart($request);
        $order = $placeOrder($customer);

        return $this->json($this->order($order), Response::HTTP_CREATED, ['Location' => $this->generateUrl('api_order', ['id' => $order->getId()])]);
    }

    #[Route('/commandes', name: 'api_orders', methods: ['GET'])]
    public function index(OrderRepository $orders, #[CurrentUser] User $customer): Response
    {
        return $this->json(['orders' => array_map($this->order(...), $orders->forCustomer($customer))]);
    }

    #[Route('/commandes/{id}', name: 'api_order', methods: ['GET'], requirements: ['id' => EntityId::PATTERN])]
    public function show(Order $order, #[CurrentUser] User $customer): Response
    {
        if (!$order->belongsTo($customer)) {
            throw $this->createNotFoundException();
        }

        return $this->json($this->order($order));
    }

    /** « expectedRefund » est le « refundIfCancelled » montré au client avant qu'il confirme. */
    #[Route('/commandes/{id}/annuler', name: 'api_order_cancel', methods: ['POST'], requirements: ['id' => EntityId::PATTERN])]
    public function cancel(Order $order, Request $request, CancelOrder $cancelOrder, #[CurrentUser] User $customer): Response
    {
        if (!$order->belongsTo($customer)) {
            throw $this->createNotFoundException();
        }
        $payload = $request->getPayload()->all();
        $reason = \is_string($payload['reason'] ?? null) ? CancellationReason::tryFrom($payload['reason']) : null;
        if (null === $reason) {
            throw new ApiError(422, 'reason_required', 'Choisissez un motif pour annuler votre commande.');
        }
        if (!\is_int($payload['expectedRefund'] ?? null) || $payload['expectedRefund'] < 0) {
            throw new ApiError(400, 'bad_request', 'Envoyez « expectedRefund », le remboursement en centimes montré au client.');
        }
        $cancelOrder((int) $order->getId(), $reason, Money::fromCents($payload['expectedRefund']));

        return $this->json($this->order($order));
    }

    private function fillCart(Request $request): void
    {
        $payload = $request->getPayload()->all();
        $items = $payload['items'] ?? null;
        $promoCode = $payload['promoCode'] ?? null;
        if (!\is_array($items) || !array_is_list($items) || [] === $items || (null !== $promoCode && !\is_string($promoCode))) {
            throw new ApiError(400, 'bad_request', 'Envoyez « items », une liste de plats non vide, et « promoCode », un texte, si besoin.');
        }

        $quantities = [];
        foreach ($items as $item) {
            $dishId = \is_array($item) ? $item['dishId'] ?? null : null;
            $quantity = \is_array($item) ? $item['quantity'] ?? null : null;
            if (!\is_int($dishId) || !\is_int($quantity) || $quantity < 1 || $quantity > Cart::MAX_QUANTITY) {
                throw new ApiError(422, 'invalid_item', 'Chaque plat a un « dishId » et une « quantity » entre 1 et '.Cart::MAX_QUANTITY.'.');
            }
            if (isset($quantities[$dishId])) {
                throw new ApiError(422, 'duplicate_dish', sprintf('Le plat %d est envoyé deux fois : additionnez les quantités.', $dishId));
            }
            $quantities[$dishId] = $quantity;
        }

        $found = [];
        foreach ($this->dishes->ofIds(array_keys($quantities)) as $dish) {
            $found[$dish->getId()] = $dish;
        }
        foreach ($quantities as $dishId => $quantity) {
            ($this->addToCart)($found[$dishId] ?? throw new ApiError(422, 'unknown_dish', sprintf("Le plat %d n'existe pas.", $dishId)), $quantity);
        }

        if (null !== $promoCode && '' !== trim($promoCode)) {
            $user = $this->getUser();
            ($this->applyPromoCode)($promoCode, $user instanceof User ? $user : null);
        }
    }

    /** @return array<string, mixed> */
    private function order(Order $order): array
    {
        $delivery = $this->deliveries->ofOrder((int) $order->getId());

        return [
            'id' => $order->getId(),
            'status' => $order->getStatus()->value,
            'statusLabel' => $order->getStatus()->label(),
            'placedAt' => $order->getPlacedAt()->format(\DATE_ATOM),
            'acceptanceDeadline' => $order->isAwaitingAcceptance() ? $order->getAcceptanceDeadline()->format(\DATE_ATOM) : null,
            'deliveredAt' => $order->getDeliveredAt()?->format(\DATE_ATOM),
            'cancelledAt' => $order->getCancelledAt()?->format(\DATE_ATOM),
            'cancellationCause' => $order->getCancellationCause()?->label(),
            'cancellationReason' => $order->getCancellationReason()?->value,
            'refundIfCancelled' => $order->getRefundIfCancelled()?->cents(),
            'restaurant' => ['id' => $order->getRestaurant()->getId(), 'name' => $order->getRestaurant()->getName()],
            'courierFirstName' => $delivery?->getCourier()?->getFirstName(),
            'lines' => $order->getLines()->map(fn (OrderLine $line) => [
                'dishName' => $line->getDishName(),
                'quantity' => $line->getQuantity(),
                'unitPrice' => $line->getUnitPrice()->cents(),
                'amount' => $line->getAmount()->cents(),
            ])->getValues(),
            'promoCode' => $order->getPromoCode() ? (string) $order->getPromoCode() : null,
            'amounts' => $this->amounts($order->getAmounts()),
            'refundedAmount' => $order->getRefundedAmount()->cents(),
        ];
    }

    /** Tous les montants sont en centimes. @return array<string, int> */
    private function amounts(OrderAmounts $amounts): array
    {
        return [
            'dishesAmount' => $amounts->dishesAmount->cents(),
            'discount' => $amounts->discount->cents(),
            'deliveryFee' => $amounts->deliveryFee->cents(),
            'amountPaid' => $amounts->amountPaid()->cents(),
        ];
    }
}
