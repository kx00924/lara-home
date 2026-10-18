<?php

namespace App\Http\Controllers;

use App\Models\Design;
use App\Models\MediaItem;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Stripe\Checkout\Session as StripeSession;
use Stripe\Stripe;

/** One-time purchases of designs and of books / videos, through Stripe or the built-in demo checkout. */
class CheckoutController extends Controller
{
    private function stripeKey(): ?string
    {
        return config('services.stripe.secret') ?: null;
    }

    /** POST /designs/{design}/checkout */
    public function start(Request $request, Design $design)
    {
        $user = $request->user();
        if ($design->is_free) {
            return redirect()->route('designs.show', $design);
        }
        if ($user->owns($design)) {
            return redirect()->route('designs.show', $design)->with('info', __('ui.checkout.already_owned'));
        }

        return $this->begin($user, ['design_id' => $design->id], $design->price, $design->currency, $design->title, $design->cover, route('designs.show', $design));
    }

    /** POST /{books|videos}/{item}/checkout */
    public function startMedia(Request $request, string $type, MediaItem $item)
    {
        $user = $request->user();
        $show = route('media.show', [$type, $item]);
        abort_unless($item->type === MediaController::typeOf($type) && $item->is_active, 404);
        if ($item->is_free) {
            return redirect()->to($show);
        }
        if ($user->ownsMedia($item)) {
            return redirect()->to($show)->with('info', __('ui.checkout.already_owned_item'));
        }

        return $this->begin($user, ['media_item_id' => $item->id], $item->price, $item->currency, $item->title, $item->cover_image, $show);
    }

    /** Reuses a pending order for the same item, then sends the customer to Stripe or to the demo page. */
    private function begin(User $user, array $itemKey, float $amount, string $currency, string $title, ?string $image, string $cancelUrl)
    {
        $order = Order::firstOrCreate(
            ['user_id' => $user->id, 'status' => 'pending'] + $itemKey,
            ['amount' => $amount, 'currency' => $currency, 'provider' => $this->stripeKey() ? 'stripe' : 'demo']
        );

        if ($this->stripeKey()) {
            Stripe::setApiKey($this->stripeKey());
            $session = StripeSession::create([
                'mode' => 'payment',
                'customer_email' => $user->email,
                'line_items' => [[
                    'quantity' => 1,
                    'price_data' => [
                        'currency' => strtolower($currency),
                        'unit_amount' => (int) round($amount * 100),
                        'product_data' => ['name' => $title, 'images' => array_values(array_filter([$image && str_starts_with($image, 'http') ? $image : ($image ? url($image) : null)]))],
                    ],
                ]],
                'metadata' => ['order_id' => $order->id],
                'success_url' => route('checkout.success', ['order' => $order->id]).'&session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => $cancelUrl.'?cancelled=1',
            ]);
            $order->update(['provider' => 'stripe', 'provider_ref' => $session->id]);

            return redirect()->away($session->url);
        }

        return redirect()->route('checkout.show', $order);
    }

    /** GET /checkout/{order}: demo checkout page. */
    public function show(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 403);
        if ($order->status === 'paid') {
            return redirect()->route('checkout.success', ['order' => $order->id]);
        }
        $order->load(['design.category', 'design.roomType', 'mediaItem.category']);
        abort_unless($order->item, 404);

        return view('checkout.show', ['order' => $order, 'item' => $order->item, 'demo' => ! $this->stripeKey()]);
    }

    /** POST /checkout/{order}/pay: demo payment (only without Stripe). */
    public function demoPay(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 403);
        abort_if($this->stripeKey(), 400, __('messages.checkout.demo_disabled'));
        if ($request->input('outcome') === 'fail') {
            $order->update(['status' => 'failed']);

            return back()->with('error', __('ui.checkout.declined'));
        }
        $order->markPaid('demo_'.now()->timestamp);

        return redirect()->route('checkout.success', ['order' => $order->id]);
    }

    /** GET /checkout/success?order=&session_id= */
    public function success(Request $request)
    {
        $order = Order::with(['design', 'mediaItem'])->findOrFail($request->query('order'));
        abort_unless($order->user_id === $request->user()->id, 403);
        if ($request->query('session_id') && $this->stripeKey() && $order->status !== 'paid') {
            Stripe::setApiKey($this->stripeKey());
            $session = StripeSession::retrieve($request->query('session_id'));
            if ($session->payment_status === 'paid') {
                $order->markPaid($session->id);
            }
        }

        return view('checkout.success', ['order' => $order]);
    }
}
