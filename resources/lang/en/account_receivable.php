<?php

return [
    'created' => 'Account receivable created successfully.',
    'paid_off' => 'Account receivable successfully cleared.',
    'not_found' => 'Account receivable not found.',
    'generate_error' => 'Could not generate the accounts receivable. Please try again or contact support.',
    'installments_not_identified' => 'Could not identify how many installments should be generated. Please try again or contact support.',
    'card_payoff_error' => 'Could not settle the account receivable linked to the given card. Please try again or contact support.',
    'status_not_payable' => 'The account receivable with code :id is ":status" and cannot be settled.',
    'has_receipts' => 'The account receivable has receipts and cannot be deleted. Reverse the settlements first.',
    'invalid_charge_amount' => 'The given charge amount is invalid.',
    'invalid_addition' => 'The addition amount is invalid.',
    'invalid_payoff_amount' => 'The settlement amount is invalid.',
    'invalid_discount' => 'The discount amount is invalid.',
    'invalid_interest' => 'The interest amount is invalid.',
    'invalid_fine' => 'The fine amount is invalid.',
    'default_description' => 'Financial revenue',
    'payoff_history' => 'Settlement of account receivable code :id',
    'partial_payoff_history' => 'Partial settlement of account receivable code :id - Customer: :customer',
    'automatic_payoff_note' => 'Automatic settlement generated when the charge was created.',
];
