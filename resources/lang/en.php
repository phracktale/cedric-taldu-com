<?php

/**
 * Translation catalogue — English (05-i18n-seo §4).
 *
 * FLAT array of keys, identical set to `fr.php` (the parity test enforces it).
 *
 * @return array<string, string>
 */

declare(strict_types=1);

return [
    // Navigation and chrome
    'nav.gallery' => 'Gallery',
    'nav.gallery_open' => 'Show the galleries',
    'gallery.intro' => 'The works, gathered by technique and by line of research.',
    'gallery.all_works' => 'View all works',
    'gallery.all_works_title' => 'All works',
    'nav.cart' => 'Cart',

    // Footer
    'footer.terms' => 'Terms',
    'footer.contact' => 'Contact',

    // Preproduction banner

    // Cart
    'cart.title' => 'Your cart',
    'cart.empty' => 'Your cart is empty.',
    'cart.item' => 'Item',
    'cart.quantity' => 'Quantity',
    'cart.amount' => 'Amount',
    'cart.remove' => 'Remove',
    'cart.update' => 'Update',
    'cart.subtotal' => 'Subtotal',
    'cart.reminder' => 'Shipping and any VAT are calculated at the next step.',
    'cart.checkout' => 'Proceed to checkout',
    'cart.added' => 'Added to your cart.',
    'cart.view' => 'View cart',
    'cart.confirm_title' => 'Confirm',
    'cart.confirm_intro' => 'Please confirm adding this item to your cart.',
    'cart.confirm_button' => 'Add to cart',

    // Forms (shared elements)

    // Checkout funnel
    'checkout.title' => 'Your order',
    'checkout.summary' => 'Summary',
    'checkout.your_details' => 'Your details',
    'checkout.name' => 'Name',
    'checkout.email' => 'Email address',
    'checkout.phone' => 'Phone (optional)',
    'checkout.delivery_method' => 'Delivery method',
    'checkout.shipping' => 'Shipping via :carrier',
    'checkout.pickup' => 'Hand delivery (:place and within :radius km)',
    'checkout.appointment' => 'Delivery by appointment (oversized work)',
    'checkout.appointment_price' => 'To be agreed',
    'checkout.appointment_notice' => 'Oversized work: no automatic shipping. After your order, we will agree on the delivery arrangements together, by phone or video call.',
    'checkout.shipping_address' => 'Shipping address',
    'checkout.address' => 'Address',
    'checkout.address_line2' => 'Address line 2 (optional)',
    'checkout.postal_code' => 'Postal code',
    'checkout.city' => 'City',
    'checkout.country' => 'Country',
    'checkout.note' => 'Note (optional)',
    'checkout.accept_terms' => 'I accept the terms and conditions',
    'checkout.privacy' => '— your data is used to process the order:',
    'checkout.privacy_link' => 'privacy policy',
    'checkout.read' => '(read)',
    'checkout.pdf' => '(PDF)',
    'checkout.pay' => 'Proceed to payment',
    'checkout.delivery' => 'Delivery',
    'checkout.travel_free' => 'No travel costs',
    'checkout.on_request' => 'On request',
    // Shipping on quote (2026-10-26).
    'checkout.quote_required' => 'Shipping for “:oeuvre” is quoted on request: write to us to order it, and we will reply with the amount.',
    'checkout.quote_contact' => 'Request a shipping quote',
    'checkout.quote_rejected' => 'Shipping for this order is quoted on request: write to us to order it.',
    'checkout.shipping_cost' => 'Shipping',
    'checkout.total' => 'Total',
    'checkout.delivery_estimate' => 'Estimated delivery between :from and :to.',
    'checkout.no_withdrawal' => 'No right of withdrawal (article L221-28 of the French Consumer Code): :items, printed on demand for you.',
    'checkout.pickup_notice' => 'Hand delivery by appointment, after payment is confirmed, within :radius km of :place. Further away, please choose shipping.',
    'checkout.shipping_note' => 'Rate for France; adjusted to your destination.',
    'checkout.payment_secure' => 'Secure card payment via Stripe.',

    // Order confirmation
    'confirmation.pending_title' => 'Payment being confirmed',
    'confirmation.pending_text' => 'Your payment is being processed. This page refreshes automatically.',
    'confirmation.paid_title' => 'Thank you for your order',
    'confirmation.paid_text' => 'Your payment has been received. A confirmation email is on its way.',
    'confirmation.failed_title' => 'Order not completed',
    'confirmation.failed_text' => 'The payment did not go through. You have not been charged.',
    'confirmation.reference' => 'Reference',
    'confirmation.total' => 'Total',
    'confirmation.back_home' => 'Back to home',

    // Home
    'home.hero_cta' => 'View the works',
    'home.showcase_label' => 'Featured works',
    'home.galleries_eyebrow' => 'Galleries',
    'home.galleries_title' => 'The work, by medium',
    'home.gallery_link' => 'View :name',
    'home.studio_portrait' => 'Studio portrait',
    'home.studio_cta' => 'Path and approach',
    'home.shop_cta' => 'See available works',
    'home.triptych_cta' => 'Read the booklet',
    'home.news_eyebrow' => 'News',
    'home.news_title' => 'Exhibitions and work in progress',

    // Artwork page
    'artwork.zoom' => 'Click to enlarge',
    'artwork.acquire' => 'Acquire this work',
    'artwork.ask_question' => 'Ask a question',
    'artwork.prints' => 'Prints',
    'artwork.editions_remaining' => ':count remaining',
    'artwork.add_to_cart' => 'Add to cart',
    'artwork.related' => 'From the same series',
    'artwork.oversized' => 'Oversized — delivery arranged by appointment, by phone or video call.',
    'artwork.available_in_shop' => 'Available in the shop',
    'artwork.original_available' => 'Original available',
    'artwork.original_heading' => 'Original artwork — unique piece',
    'artwork.acquire_original' => 'Acquire the original',
    // Copies sold in quantity (2026-10-27).
    'artwork.copies_heading' => 'For sale',
    'artwork.add_to_cart' => 'Add to cart',
    'artwork.prints_heading' => 'Prints of this work',
    'artwork.fine_art_heading' => 'Fine art print',
    'artwork.fine_art_desc' => 'Fine art print on demand — choose the size.',
    'artwork.prints_no_withdrawal' => 'These prints are made on demand for you by our printing partner: they are not eligible for the right of withdrawal (article L221-28 of the French Consumer Code).',
    'artwork.limited_heading' => 'Hand-finished limited edition',
    'artwork.limited_desc' => 'Numbered, signed and finished in ink by the artist.',

    // Category
    'category.series' => 'Series',
    'category.all' => 'All',
    'category.works' => 'Works',
    'category.pagination' => 'Pagination',
    'category.empty' => 'No works to show yet.',

    // Contact
    'contact.about' => 'Your question is about:',
    'nav.account' => 'My account',
    'account.login_intro' => 'Enter the email address used for your orders: we will send you a sign-in link, no password needed.',
    'account.email' => 'Email address',
    'account.send_link' => 'Get the link',
    'account.link_sent' => 'If this address has placed an order, a sign-in link has just been sent to it. It is valid for 20 minutes.',
    'account.throttled' => 'Too many requests: please try again in a few minutes.',
    'account.invalid_link' => 'This link is no longer valid. Request a new one below.',
    'account.orders' => 'My orders',
    'account.no_orders' => 'No orders yet.',
    'account.order' => 'Order',
    'account.date' => 'Date',
    'account.status' => 'Status',
    'account.newsletter_title' => 'Newsletter',
    'account.newsletter_on' => 'You receive news from the studio.',
    'account.newsletter_off' => 'You do not receive news from the studio.',
    'account.subscribe' => 'Subscribe',
    'account.unsubscribe' => 'Unsubscribe',
    'account.logout' => 'Sign out',
    'account.back' => 'Back to my orders',
    'account.items' => 'Items',
    'account.shipping_address' => 'Delivery',
    'account.billing_address' => 'Billing',
    'account.billing_same' => 'Same as the delivery address.',
    'account.payment' => 'Payment',
    'account.paid_on' => 'Paid on',
    'account.payment_ref' => 'Transaction reference',
    'account.tracking' => 'Tracking',
    'account.invoice' => 'Download the invoice (PDF)',
    'newsletter.consent' => 'I would like to receive news from the studio (exhibitions, new works). '
        . 'Unsubscribe at any time.',
    'newsletter.unsubscribe_title' => 'Unsubscribe from the newsletter',
    'newsletter.unsubscribe_intro' => 'You will no longer receive news from the studio at :email.',
    'newsletter.unsubscribe_confirm' => 'Confirm unsubscription',
    'newsletter.unsubscribed' => 'Done: you have been unsubscribed from the newsletter.',
    'newsletter.invalid_link' => 'This unsubscribe link is not valid.',

    // Journal / news
    // Search Console feedback, 2026-10-26.
];
