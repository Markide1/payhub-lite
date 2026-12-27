<?php

declare(strict_types=1);

namespace App\Http\Controllers\Pay;

use App\Http\Pay\PayPageRenderer;
use App\Payments\Actions\ClaimTillPayment;
use App\Payments\Exceptions\RuleViolation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/** The payer paid at the merchant's Till and types the receipt code from the M-PESA message. */
final class ClaimController
{
    public function __construct(private readonly PayPageRenderer $page) {}

    public function __invoke(Request $request, string $publicId, ClaimTillPayment $claim): Response|RedirectResponse
    {
        $payment = $this->page->find($publicId);
        $input = Validator::make($request->all(), ['receipt' => ['required', 'string', 'max:20'], 'phone' => ['required', 'string', 'max:20']]);
        if ($input->fails()) {
            return $this->page->render($payment, 'Enter your M-PESA receipt code and the phone number you paid from.', status: 422);
        }
        try {
            $claim->handle($payment, $request->string('receipt')->toString(), $request->string('phone')->toString());
        } catch (ValidationException $e) {
            return $this->page->render($payment, collect($e->errors())->flatten()->first(), status: 422);
        } catch (RuleViolation $e) {
            return $this->page->render($payment, $e->getMessage(), status: $e->httpStatus);
        }

        return redirect('/pay/'.$payment->public_id, 303)->with('notice', 'Thank you. We have your receipt code and will confirm the payment as soon as it shows on the merchant statement.');
    }
}
