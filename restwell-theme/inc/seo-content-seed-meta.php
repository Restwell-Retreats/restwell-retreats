<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Focus keyphrases are for admin scoring and needn't appear verbatim in the title. */
function restwell_get_seo_meta_defaults_by_slug() {
	return array(
		'how-it-works'          => array(
			'meta_title'       => 'How to book a stay at Restwell, step by step',
			'meta_description' => 'How to book a stay at Restwell, from your first message to the front door. We check the bungalow fits before you pay any deposit.',
			'focus_keyphrase'  => 'how to book a stay at restwell',
		),
		'home'                  => array(
			'meta_title'       => 'Disabled holiday cottage by the sea in Whitstable, Kent',
			'meta_description' => 'A disabled holiday cottage by the sea in Whitstable, Kent, with a level wet room and ceiling hoist. It sleeps five, and home care is there if you want it.',
			'focus_keyphrase'  => 'disabled holiday cottages by the sea',
		),
		'the-property'          => array(
			'meta_title'       => 'Coastal Holiday Cottage with Disabled Access & Equipment',
			'meta_description' => 'Ground-floor holiday cottage with disabled access: two bedrooms, a ceiling hoist in the accessible bedroom, a purpose-built wet room and an enclosed garden.',
			'focus_keyphrase'  => 'holiday cottage with disabled access',
		),
		'accessibility'         => array(
			'meta_title'       => 'Disabled holiday cottage | Wet Room, Hoists and Hospital Bed',
			'meta_description' => 'A disabled holiday cottage in Whitstable, UK, with a level wet room, ceiling and mobile hoists and a hospital-style profiling bed. Every measurement is here.',
			'focus_keyphrase'  => 'disabled holiday cottage with wet room and hoists',
		),
		'who-its-for'           => array(
			'meta_title'       => 'Seaside Holidays for Disabled Adults, Older People & Carers',
			'meta_description' => 'Holidays by the sea in Whitstable for disabled adults, older people with limited mobility and their carers. Our private holiday home sleeps five.',
			'focus_keyphrase'  => 'holidays for disabled adults',
		),
		'pricing'               => array(
			'meta_title'       => 'Accessible Holiday Prices at Restwell Retreats, Whitstable',
			'meta_description' => 'Check Restwell Retreats prices from £185 a night in Whitstable, Kent. Level access, ceiling-track hoist, mobile hoist and purpose-built wet room included.',
			'focus_keyphrase'  => 'restwell retreats prices',
		),
		'whitstable-area-guide' => array(
			'meta_title'       => 'Is Whitstable Wheelchair Friendly? A Local Access Guide',
			'meta_description' => 'Is Whitstable wheelchair friendly? Tankerton’s promenade and the harbour are level and step-free, with a Changing Places toilet, but the beach is shingle.',
			'focus_keyphrase'  => 'is whitstable wheelchair friendly',
		),
		'enquire'               => array(
			'meta_title'       => 'Contact Restwell Retreats about Accessible Accommodation',
			'meta_description' => 'Contact Restwell Retreats about accessible accommodation on 01622 809881, by email or our form. Ask about dates, access features or home care on holiday.',
			'focus_keyphrase'  => 'contact restwell retreats',
		),
		'faq'                   => array(
			'meta_title'       => 'FAQs About Disabled Holidays in the UK | Restwell Retreats',
			'meta_description' => 'Read our FAQ about disabled holidays in the UK. Find clear answers on door widths, ceiling hoists, home care, prices and funding before you book.',
			'focus_keyphrase'  => 'faq about disabled holidays uk',
		),
		'resources'             => array(
			'meta_title'       => 'Grants for disabled holidays and other ways to pay',
			'meta_description' => 'Holiday grants for disabled adults and carers, plus council and NHS funding. Here’s what each covers, and the paperwork we can send your funder.',
			'focus_keyphrase'  => 'grants for disabled holidays',
		),
		'funding-and-support'   => array(
			'meta_title'       => 'Grants for disabled holidays and other ways to pay',
			'meta_description' => 'Holiday grants for disabled adults and carers, plus council and NHS funding. Here’s what each covers, and the paperwork we can send your funder.',
			'focus_keyphrase'  => 'grants for disabled holidays',
		),
		'blog'                  => array(
			'meta_title'       => 'Accessible holiday guides from Restwell Retreats',
			'meta_description' => 'Accessible tourism & travel guides from Restwell Retreats: accessible activities on the Kent coast, paying for disabled holidays, and accessible accommodation.',
			'focus_keyphrase'  => 'accessible holidays uk',
		),
		'our-story'             => array(
			'meta_title'       => 'Our Experience of Accessible Holidays: Why We Built Restwell',
			'meta_description' => 'Our experience of accessible holidays shaped Restwell in Whitstable. Book a private adapted bungalow with optional home care from Continuity of Care Services.',
			'focus_keyphrase'  => 'Our Experience of Accessible Holidays',
		),
		'optional-care'         => array(
			'meta_title'       => 'Disabled holidays with carers provided in Whitstable, Kent',
			'meta_description' => 'Disabled holidays in Whitstable with carers provided if you want them. Our sister company, Continuity of Care Services, rated Good by the CQC, quotes for care.',
			'focus_keyphrase'  => 'disabled holidays with carers provided',
		),
		'your-stay'                                => array(
			'meta_title'       => 'Your stay at Restwell, for booked guests',
			'meta_description' => 'Your stay is the private page for booked Restwell guests: how to get in, the Welcome Guide and the house rules. Sign in with the email on your booking.',
			'focus_keyphrase'  => 'restwell your stay',
		),
		'guest-guide'                              => array(
			'meta_title'       => 'Restwell guest guide for confirmed stays',
			'meta_description' => 'The Restwell guest guide for booked guests: check-in, WiFi, the bins and the list of jobs before you leave. We email you the access code.',
			'focus_keyphrase'  => 'restwell guest guide',
		),
		'accessible-beaches-coastal-walks-kent'    => array(
			'meta_title'       => 'Accessible beaches and coastal walks in Kent',
			'meta_description' => 'Which accessible beaches in Kent work with a wheelchair? See the level promenades, where shingle stops you, and where to borrow a beach wheelchair in Thanet.',
			'focus_keyphrase'  => 'accessible beaches kent',
		),
		'direct-payment-holiday-accommodation'     => array(
			'meta_title'       => 'Can I use direct payments for a holiday? A UK guide',
			'meta_description' => 'Can you use direct payments for a holiday? They rarely cover the stay itself, but they can often pay for your care while you’re away. Here’s what to ask.',
			'focus_keyphrase'  => 'can I use direct payments for a holiday',
		),
		'revitalise-alternatives-accessible-holidays' => array(
			'meta_title'       => 'Revitalise holidays: what happened, and where to go now',
			'meta_description' => 'Revitalise holidays ended when its centres closed in November 2024, and it now gives respite grants. Here’s where to find a break with care now.',
			'focus_keyphrase'  => 'revitalise holidays',
		),
		'how-to-choose-accessible-self-catering-holiday' => array(
			'meta_title'       => 'How to choose an accessible holiday cottage: a checklist',
			'meta_description' => 'Here’s how to choose an accessible holiday cottage. Check the equipment, beds, parking, nearby care and cancellation terms before you pay.',
			'focus_keyphrase'  => 'how to choose an accessible holiday cottage',
		),
		'carers-respite-holiday-guide'             => array(
			'meta_title'       => 'Respite for carers: how to get a break from caring',
			'meta_description' => 'Respite for carers means someone else helps while you take a break. Here’s how to ask your council, what a carer’s assessment covers and who pays.',
			'focus_keyphrase'  => 'respite for carers',
		),
		'holiday-grants-for-carers' => array(
			'meta_title'       => 'Holiday grants for carers: who can help pay for a break',
			'meta_description' => 'Holiday grants for carers in the UK: Revitalise, the Respite Association, your council and Turn2us. Who can apply, what each pays and how to ask.',
			'focus_keyphrase'  => 'holiday grants for carers',
		),
		'holiday-cottage-with-hoist' => array(
			'meta_title'       => 'Holiday cottages with a hoist: what to check',
			'meta_description' => 'Ceiling hoist or mobile hoist? How to check weight limits, slings, space and safety checks before you book a holiday cottage with a hoist.',
			'focus_keyphrase'  => 'holiday cottage with a hoist',
		),
		'what-to-pack-accessible-self-catering-uk' => array(
			'meta_title'       => 'A self-catering packing list for an accessible UK holiday',
			'meta_description' => 'A self-catering packing list for a UK holiday, with the extras for access needs: medicines, your sling, chargers and supplies, plus what Restwell provides.',
			'focus_keyphrase'  => 'self catering packing list uk',
		),
		'accessible-parking-whitstable-tankerton' => array(
			'meta_title'       => 'Blue Badge parking in Whitstable and Tankerton',
			'meta_description' => 'Blue Badge parking in Whitstable: three free hours in council car parks, which ones need your badge registered first, and where to park for Tankerton.',
			'focus_keyphrase'  => 'blue badge parking whitstable',
		),
		'chc-respite-holiday-accommodation-uk' => array(
			'meta_title'       => 'Does the NHS pay for respite care? What CHC covers',
			'meta_description' => 'Does the NHS pay for respite care? Yes, if you get NHS Continuing Healthcare, but not for the holiday itself. Here’s what CHC covers and what to ask.',
			'focus_keyphrase'  => 'does the nhs pay for respite care',
		),
		'hire-mobility-scooter-equipment-uk-holiday' => array(
			'meta_title'       => 'Mobility scooter and wheelchair hire in Whitstable',
			'meta_description' => 'Mobility scooter hire in Whitstable: where to hire a scooter or wheelchair, what it costs, the rules for scooters, and what’s already at Restwell.',
			'focus_keyphrase'  => 'mobility scooter hire whitstable',
		),
		'accessible-train-travel-whitstable-kent' => array(
			'meta_title'       => 'Is Whitstable station step-free? Trains to Whitstable',
			'meta_description' => 'Is Whitstable station step-free? Yes, by two entrances. Here’s which to use, how to book Passenger Assist, and taking a wheelchair or scooter on the train.',
			'focus_keyphrase'  => 'whitstable station step free',
		),
		'travel-insurance-disability-uk-self-catering' => array(
			'meta_title'       => 'Travel insurance for a UK holiday if you’re disabled',
			'meta_description' => 'Travel insurance for a UK holiday if you’re disabled: why it’s worth having, what to tell the insurer, wheelchair cover and what to do if refused.',
			'focus_keyphrase'  => 'travel insurance disabled uk',
		),
		'personal-budget-short-break-care-act' => array(
			'meta_title'       => 'Do social services pay for holidays? Your council’s duties',
			'meta_description' => 'Do social services pay for holidays? Not usually for the stay, but your council can pay for care that gives you a break. Here’s what the Care Act says.',
			'focus_keyphrase'  => 'do social services pay for holidays',
		),
		'accessible-eating-out-whitstable-kent' => array(
			'meta_title'       => 'Accessible places to eat in Whitstable and Kent',
			'meta_description' => 'Accessible eating out near Whitstable and the Kent coast: step-free entries, toilet routes, quieter tables, and harbour crowding tactics.',
			'focus_keyphrase'  => 'accessible eating out whitstable',
		),
		'changing-places-toilets-kent-coast-days-out' => array(
			'meta_title'       => 'Changing Places toilets for Kent coast days out',
			'meta_description' => 'Changing Places and accessible toilets for Kent coast days out: how CP differs from standard loos, mapping stops, and pairing with beach plans.',
			'focus_keyphrase'  => 'changing places toilets kent coast',
		),
		'quieter-times-whitstable-low-crowd-access' => array(
			'meta_title'       => 'The best time to visit Whitstable, season by season',
			'meta_description' => 'The best time to visit Whitstable depends on what you want: quieter streets, warm weather or oysters. Here’s each season, the busy dates and calmer times.',
			'focus_keyphrase'  => 'best time to visit whitstable',
		),
		'how-to-read-holiday-cottage-access-statement' => array(
			'meta_title'       => 'Will my wheelchair fit? Door widths and access statements',
			'meta_description' => 'Will your wheelchair fit? Door widths, turning space, hoist clearance and bed heights explained, plus what to ask when an access statement leaves gaps.',
			'focus_keyphrase'  => 'wheelchair door width',
		),
		'fatigue-friendly-whitstable-coastal-day' => array(
			'meta_title'       => 'Accessible days out in Kent, from Whitstable',
			'meta_description' => 'Accessible days out in Kent near Whitstable: what’s step-free for a wheelchair, where to borrow one, free carer tickets and Changing Places toilets.',
			'focus_keyphrase'  => 'accessible days out kent',
		),
		'privacy-policy'        => array(
			'meta_title'       => 'Restwell Retreats | Our Privacy Policy',
			'meta_description' => 'Read the Restwell Retreats privacy policy to see what we collect when you enquire or book, how long we keep data, and your UK GDPR rights.',
			'focus_keyphrase'  => 'restwell retreats privacy policy',
		),
		'terms-and-conditions'  => array(
			'meta_title'       => 'Restwell Retreats | Booking Terms and Conditions',
			'meta_description' => 'The Restwell Retreats terms and conditions cover deposits, cancelling and changing dates. They also cover guest numbers and what happens if we cancel.',
			'focus_keyphrase'  => 'restwell retreats terms and conditions',
		),
		'accessibility-policy'  => array(
			'meta_title'       => 'Restwell Retreats | Our Website Accessibility Statement',
			'meta_description' => 'Our website accessibility statement: How Restwell Retreats test this website against WCAG 2.2 AA and requesting one of our pages in an alternative format.',
			'focus_keyphrase'  => 'restwell retreats website accessibility statement',
		),
	);
}

function restwell_get_seo_default_meta_for_post_id( $post_id ) {
	$post_id = absint( $post_id );
	$empty   = array(
		'meta_title'        => '',
		'meta_description'  => '',
		'focus_keyphrase'   => '',
	);
	if ( $post_id < 1 ) {
		return $empty;
	}

	$post = get_post( $post_id );
	if ( ! $post instanceof WP_Post ) {
		return $empty;
	}

	$map  = restwell_get_seo_meta_defaults_by_slug();
	$slug = $post->post_name;
	if ( isset( $map[ $slug ] ) ) {
		return $map[ $slug ];
	}

	$front = (int) get_option( 'page_on_front', 0 );
	if ( $front === $post_id && isset( $map['home'] ) ) {
		return $map['home'];
	}

	$posts_page = (int) get_option( 'page_for_posts', 0 );
	if ( $posts_page === $post_id && isset( $map['blog'] ) ) {
		return $map['blog'];
	}

	return $empty;
}

/** Fills only empty keys unless $force. */
function restwell_apply_seo_meta_to_pages( $force = false ) {
	$map = restwell_get_seo_meta_defaults_by_slug();

	$apply = static function ( $post_id, $seo ) use ( $force ) {
		if ( $force || get_post_meta( $post_id, 'meta_title', true ) === '' ) {
			update_post_meta( $post_id, 'meta_title', $seo['meta_title'] );
		}
		if ( $force || get_post_meta( $post_id, 'meta_description', true ) === '' ) {
			update_post_meta( $post_id, 'meta_description', $seo['meta_description'] );
		}
		if ( ! empty( $seo['focus_keyphrase'] ) && ( $force || get_post_meta( $post_id, 'focus_keyphrase', true ) === '' ) ) {
			update_post_meta( $post_id, 'focus_keyphrase', $seo['focus_keyphrase'] );
		}
	};

	$pages = get_pages(
		array(
			'post_status' => 'publish',
			'number' => 500,
		)
	);
	foreach ( $pages as $page ) {
		$slug = $page->post_name;
		if ( ! isset( $map[ $slug ] ) ) {
			continue;
		}
		$apply( (int) $page->ID, $map[ $slug ] );
	}

	$posts = get_posts(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => 500,
			'fields'         => 'ids',
		)
	);
	foreach ( $posts as $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post ) {
			continue;
		}
		$slug = $post->post_name;
		if ( ! isset( $map[ $slug ] ) ) {
			continue;
		}
		$apply( (int) $post_id, $map[ $slug ] );
	}
}
