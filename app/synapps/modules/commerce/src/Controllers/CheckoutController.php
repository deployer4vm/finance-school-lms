<?php

declare(strict_types=1);

namespace SynApps\Modules\Commerce\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use SynApps\Modules\Academy\Services\LearningAccess;
use SynApps\Modules\Commerce\Models\Order;
use SynApps\Modules\Commerce\Models\Voucher;
use SynApps\Modules\Commerce\Services\OrderCheckout;
use SynApps\Modules\Commerce\Services\PaymentHubCheckout;
use SynApps\Modules\Commerce\Services\PaymentHubSettings;
use SynApps\Modules\Commerce\Services\PaymentHubUnavailable;
use VmEngine\SynAuth\Models\User;

class CheckoutController extends Controller
{
    public function __construct(private LearningAccess $access, private OrderCheckout $checkout) {}

    public function index(Request $request): Response
    {
        $learner = $this->access->actor($request);
        $orders = Order::where('user_id', $learner->id)->latest('id')->paginate(20);

        return response()->view('commerce::orders.index', compact('orders'))->header('Cache-Control', 'private, no-store');
    }

    public function show(Request $request, string $publicId, PaymentHubSettings $hub): Response
    {
        $learner = $this->access->actor($request);
        $order = $this->ownedOrder($learner, $publicId);
        $hubCanLoad = $hub->ready() && ($hub->sells() || $order->hub_request !== null);
        $isHub = $order->payment_provider === PaymentHubCheckout::PROVIDER;

        return response()->view('commerce::orders.show', compact('order', 'hubCanLoad', 'isHub'))->header('Cache-Control', 'private, no-store');
    }

    public function preview(Request $request, string $type, string $slug): Response
    {
        $learner = $this->access->actor($request);
        $input = $request->input('voucher');
        $voucher = is_string($input) ? substr($input, 0, 40) : null;
        $voucherIssue = null;
        try {
            $voucher = $request->validate(['voucher' => ['nullable', 'string', 'regex:'.Voucher::CODE_PATTERN]], [
                'voucher.regex' => 'Enter a valid voucher code.',
                'voucher.string' => 'Enter a valid voucher code.',
            ])['voucher'] ?? null;
            [$product, $existing] = $this->checkout->preview($learner, $type, $slug, $voucher);
        } catch (ValidationException $exception) {
            $voucherIssue = $exception->errors()['voucher'][0] ?? null;
            if ($voucherIssue === null) {
                throw $exception;
            }
            [$product, $existing] = $this->checkout->preview($learner, $type, $slug, null);
        }

        return response()->view('commerce::orders.checkout', compact('type', 'slug', 'product', 'voucher', 'voucherIssue', 'existing'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, string $type, string $slug): RedirectResponse
    {
        $learner = $this->access->actor($request);
        $data = $request->validate([
            'voucher' => ['nullable', 'string', 'regex:'.Voucher::CODE_PATTERN],
            'expected_amount_minor' => ['nullable', 'integer', 'min:0'],
        ]);
        $order = $this->checkout->place($learner, $type, $slug, $data['voucher'] ?? null,
            isset($data['expected_amount_minor']) ? (int) $data['expected_amount_minor'] : null);

        return redirect()->route('commerce.orders.show', $order->public_id);
    }

    public function cancel(Request $request, string $publicId): RedirectResponse
    {
        $order = $this->ownedOrder($this->access->actor($request), $publicId);
        $this->checkout->cancelDraft($order);

        return redirect()->route('commerce.orders.show', $publicId)->with('success', 'Draft order cancelled.');
    }

    public function payment(Request $request, string $publicId, PaymentHubCheckout $payment): RedirectResponse
    {
        $learner = $this->access->actor($request);
        $order = $this->ownedOrder($learner, $publicId);

        try {
            $payment->loadInstructions($order, $learner);
        } catch (PaymentHubUnavailable) {
            return redirect()->route('commerce.orders.show', $publicId)->withErrors([
                'payment' => 'Payment instructions are temporarily unavailable. Retry from this order.',
            ]);
        }

        return redirect()->route('commerce.orders.show', $publicId);
    }

    private function ownedOrder(User $learner, string $publicId): Order
    {
        return Order::where('user_id', $learner->id)->where('public_id', $publicId)->firstOrFail();
    }
}
