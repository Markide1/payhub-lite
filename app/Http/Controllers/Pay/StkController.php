<?php

declare(strict_types=1);

namespace App\Http\Controllers\Pay;

use App\Http\Pay\PayPageRenderer;
use App\Payments\Actions\StartStk;
use App\Payments\Exceptions\RuleViolation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/** The payer enters a phone number and gets an M-PESA prompt. */
final class StkController
{
    public function __construct(private readonly PayPageRenderer $page) {}

    public function __invoke(Request $request, string $publicId, StartStk $start): Response|RedirectResponse
    {
        $payment = $this->page->find($publicId);
        $input = Validator::make($request->all(), ['phone' => ['required', 'string', 'max:20']]);
        if ($input->fails()) {
            return $this->page->render($payment, 'Enter the mobile number to send the prompt to.', status: 422);
        }
        try {
            $start->handle($payment, $request->string('phone')->toString());
        } catch (ValidationException $e) {
            return $this->page->render($payment, collect($e->errors())->flatten()->first(), status: 422);
        } catch (RuleViolation $e) {
            return $this->page->render($payment, $e->getMessage(), status: $e->httpStatus);
        }

        return redirect('/pay/'.$payment->public_id.'/return', 303);
    }
}
