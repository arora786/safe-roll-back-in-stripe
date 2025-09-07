private function safeRollback($subscriptionId, $originalPriceId)
{
    $subscription = Subscription::retrieve($subscriptionId);
    $customer = \Stripe\Customer::retrieve($subscription->customer);
    
    // Store original balance
    $originalBalance = $customer->balance;
    
    // Perform rollback
    $updatedSubscription = Subscription::update($subscriptionId, [
        'items' => [
            [
                'id' => $subscription->items->data[0]->id,
                'price' => $originalPriceId,
            ]
        ],
        'proration_behavior' => 'none', // Try to prevent credits
    ]);
    
    // Check if unwanted credit was created
    $updatedCustomer = \Stripe\Customer::retrieve($subscription->customer);
    $balanceChange = $updatedCustomer->balance - $originalBalance;
    
    if ($balanceChange > 0) {
        // Unwanted credit was created, remove it
        \Stripe\Customer::createBalanceTransaction($subscription->customer, [
            'amount' => -$balanceChange,
            'currency' => 'usd', 
            'description' => 'Removing unwanted credit from failed upgrade rollback'
        ]);
    }
    
    return $updatedSubscription;
}
