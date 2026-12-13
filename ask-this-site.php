<?php
/**
 * Plugin Name: Ask This Site
 * Description: An AI chat assistant that answers visitor questions from your own posts and pages, using the Claude API, with a monthly spending cap.
 * Version: 0.1.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Aaron Smith
 * License: GPL-2.0-or-later
 * Text Domain: ask-this-site
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Models the settings page offers, with prices in dollars per million tokens.
function ats_models() {
	return array(
		'claude-opus-5-5'  => array( 'label' => 'Claude Opus 5.5 (best answers)', 'input' => 4.00, 'output' => 20.00 ),
		'claude-haiku-5-5' => array( 'label' => 'Claude Haiku 5.5 (lowest cost)', 'input' => 0.10, 'output' => 0.50 ),
	);
}

function ats_get_settings() {
	$defaults = array(
		'api_key'     => '',
		'model'       => 'claude-opus-5-5',
		'monthly_cap' => 5,
		'bubble'          => 0,
		'allowed_domains' => '',
	);
	return wp_parse_args( get_option( 'ats_settings', array() ), $defaults );
}

// A key in wp-config.php wins over the one saved in settings.
function ats_api_key() {
	if ( defined( 'ATS_API_KEY' ) && ATS_API_KEY ) {
		return ATS_API_KEY;
	}
	$settings = ats_get_settings();
	return $settings['api_key'];
}

add_action( 'admin_menu', 'ats_add_settings_page' );
function ats_add_settings_page() {
	add_options_page( 'Ask This Site', 'Ask This Site', 'manage_options', 'ask-this-site', 'ats_render_settings_page' );
}

add_action( 'admin_init', 'ats_register_settings' );
function ats_register_settings() {
	register_setting( 'ats_settings_group', 'ats_settings', array( 'sanitize_callback' => 'ats_sanitize_settings' ) );
}

function ats_sanitize_settings( $input ) {
	$old    = ats_get_settings();
	$models = ats_models();
	$clean  = array();

	// A blank key field keeps the saved key, so the key never gets printed back into the page.
	$key = isset( $input['api_key'] ) ? trim( sanitize_text_field( $input['api_key'] ) ) : '';
	if ( ! empty( $input['remove_key'] ) ) {
		$clean['api_key'] = '';
	} else {
		$clean['api_key'] = '' === $key ? $old['api_key'] : $key;
	}

	$clean['model'] = ( isset( $input['model'] ) && isset( $models[ $input['model'] ] ) ) ? $input['model'] : 'claude-opus-5-5';

	$cap                  = isset( $input['monthly_cap'] ) ? (float) $input['monthly_cap'] : 5;
	$clean['monthly_cap'] = max( 0, round( $cap, 2 ) );

	// An unchecked box isn't sent at all, so missing means off.
	$clean['bubble'] = empty( $input['bubble'] ) ? 0 : 1;

	// One domain per line. A pasted full address is cut down to just the domain.
	$lines                    = preg_split( '/[\s,]+/', sanitize_textarea_field( $input['allowed_domains'] ?? '' ), -1, PREG_SPLIT_NO_EMPTY );
	$clean['allowed_domains'] = implode( "\n", array_unique( array_filter( array_map( 'ats_host', $lines ) ) ) );

	return $clean;
}

// "https://Example.com/contact" becomes "example.com". A port is kept, because it's part of the origin.
function ats_host( $address ) {
	$address = strtolower( trim( $address ) );
	if ( false === strpos( $address, '://' ) ) {
		$address = 'https://' . $address;
	}
	$parts = wp_parse_url( $address );
	if ( empty( $parts['host'] ) ) {
		return '';
	}
	return $parts['host'] . ( isset( $parts['port'] ) ? ':' . $parts['port'] : '' );
}

function ats_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$settings   = ats_get_settings();
	$key_in_cfg = defined( 'ATS_API_KEY' ) && ATS_API_KEY;
	?>
	<div class="wrap">
		<h1>Ask This Site</h1>

		<?php if ( '' === ats_api_key() ) : ?>
			<div class="notice notice-info"><p>No API key yet, so the chat runs in demo mode. It shows the matching pages without calling Claude.</p></div>
		<?php endif; ?>

		<form method="post" action="options.php">
			<?php settings_fields( 'ats_settings_group' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="ats_api_key">Claude API key</label></th>
					<td>
						<?php if ( $key_in_cfg ) : ?>
							<p>Set in wp-config.php.</p>
						<?php else : ?>
							<input type="password" id="ats_api_key" name="ats_settings[api_key]" value="" class="regular-text" autocomplete="off" placeholder="<?php echo $settings['api_key'] ? 'Saved. Leave blank to keep it.' : ''; ?>">
							<?php if ( $settings['api_key'] ) : ?>
								<p><label><input type="checkbox" name="ats_settings[remove_key]" value="1"> Remove the saved key</label></p>
							<?php endif; ?>
							<p class="description">Or add <code>define( 'ATS_API_KEY', 'your-key' );</code> to wp-config.php to keep it out of the database.</p>
						<?php endif; ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ats_model">Model</label></th>
					<td>
						<select id="ats_model" name="ats_settings[model]">
							<?php foreach ( ats_models() as $id => $model ) : ?>
								<option value="<?php echo esc_attr( $id ); ?>" <?php selected( $settings['model'], $id ); ?>><?php echo esc_html( $model['label'] ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ats_monthly_cap">Monthly spending cap (USD)</label></th>
					<td>
						<input type="number" id="ats_monthly_cap" name="ats_settings[monthly_cap]" value="<?php echo esc_attr( $settings['monthly_cap'] ); ?>" min="0" step="0.01" class="small-text">
						<p class="description">Once this is reached, the chat stops calling Claude until next month. 0 turns AI answers off.</p>
						<p>Spent this month: $<?php echo esc_html( number_format( ats_month_spend(), 4 ) ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row">Floating bubble</th>
					<td>
						<label><input type="checkbox" name="ats_settings[bubble]" value="1" <?php checked( $settings['bubble'], 1 ); ?>> Show a chat button in the corner of every page</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ats_allowed_domains">Allowed domains</label></th>
					<td>
						<textarea id="ats_allowed_domains" name="ats_settings[allowed_domains]" rows="4" class="regular-text" placeholder="example.com"><?php echo esc_textarea( $settings['allowed_domains'] ); ?></textarea>
						<p class="description">Other websites that may use this chat, one per line. This site is always allowed.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ats_embed">Embed code</label></th>
					<td>
						<?php $embed = '<script src="' . esc_url( plugin_dir_url( __FILE__ ) . 'assets/embed.js' ) . '" data-url="' . esc_url( rest_url( 'ask-this-site/v1/ask' ) ) . '" defer></script>'; ?>
						<textarea id="ats_embed" rows="3" class="large-text code" readonly><?php echo esc_textarea( $embed ); ?></textarea>
						<p class="description">For a site that isn't WordPress. Paste this into its pages, and add its domain above.</p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}


// The chat box's CSS and JS live in assets/. They're only loaded on pages that show the chat.
add_action( 'wp_enqueue_scripts', 'ats_register_assets' );
function ats_register_assets() {
	$url = plugin_dir_url( __FILE__ ) . 'assets/';
	wp_register_style( 'ats-chat', $url . 'chat.css', array(), '0.1.0' );
	wp_register_script( 'ats-chat', $url . 'chat.js', array(), '0.1.0', true );
	// Gives chat.js the route address as window.atsChat.url.
	wp_add_inline_script( 'ats-chat', 'window.atsChat = ' . wp_json_encode( array( 'url' => rest_url( 'ask-this-site/v1/ask' ) ) ) . ';', 'before' );
}

// [ask_this_site] shows the chat box. Works in any theme, page builder or widget area.
// Optional: [ask_this_site title="Questions?" placeholder="Ask about our services"]
add_shortcode( 'ask_this_site', 'ats_render_chat' );
function ats_render_chat( $atts ) {
	$atts = shortcode_atts(
		array(
			'title'       => 'Ask a question',
			'placeholder' => 'Type your question here',
		),
		$atts,
		'ask_this_site'
	);

	wp_enqueue_style( 'ats-chat' );
	wp_enqueue_script( 'ats-chat' );

	// A unique id per box, so two chat boxes on one page don't clash.
	$id = wp_unique_id( 'ats-chat-' );

	ob_start();
	?>
	<div class="ats-chat" id="<?php echo esc_attr( $id ); ?>">
		<h2 class="ats-chat__title" id="<?php echo esc_attr( $id ); ?>-title"><?php echo esc_html( $atts['title'] ); ?></h2>
		<div class="ats-chat__log" role="log" aria-live="polite" aria-labelledby="<?php echo esc_attr( $id ); ?>-title"></div>
		<form class="ats-chat__form">
			<label class="ats-visually-hidden" for="<?php echo esc_attr( $id ); ?>-input">Your question</label>
			<input type="text" id="<?php echo esc_attr( $id ); ?>-input" class="ats-chat__input" name="question" maxlength="300" placeholder="<?php echo esc_attr( $atts['placeholder'] ); ?>" autocomplete="off" required>
			<button type="submit" class="ats-chat__send">Ask</button>
		</form>
	</div>
	<?php
	return ob_get_clean();
}

// The same chat box as a block, for people who don't use shortcodes.
add_action( 'init', 'ats_register_block' );
function ats_register_block() {
	wp_register_script( 'ats-block', plugin_dir_url( __FILE__ ) . 'assets/block.js', array( 'wp-blocks', 'wp-element', 'wp-block-editor' ), '0.1.0', true );
	register_block_type(
		'ask-this-site/chat',
		array(
			'api_version'           => 3,
			'editor_script_handles' => array( 'ats-block' ),
			'render_callback'       => function () {
				return ats_render_chat( array() );
			},
		)
	);
}

// A chat button on every page. <details> opens and closes without any JavaScript.
add_action( 'wp_footer', 'ats_render_bubble' );
function ats_render_bubble() {
	if ( ! ats_get_settings()['bubble'] ) {
		return;
	}
	echo '<details class="ats-bubble"><summary class="ats-bubble__button">Ask</summary>';
	echo ats_render_chat( array() );
	echo '</details>';
}


// POST /wp-json/ask-this-site/v1/ask with { "question": "..." }
add_action( 'rest_api_init', 'ats_register_routes' );
function ats_register_routes() {
	register_rest_route(
		'ask-this-site/v1',
		'/ask',
		array(
			'methods'             => 'POST',
			'callback'            => 'ats_handle_question',
			// Visitors aren't logged in, so this checks which website is asking. The rate limit and monthly cap still apply.
			'permission_callback' => 'ats_origin_allowed',
			'args'                => array(
				'question' => array(
					'type'              => 'string',
					'required'          => true,
					'sanitize_callback' => 'sanitize_text_field',
					'validate_callback' => function ( $value ) {
						$length = mb_strlen( trim( (string) $value ) );
						return $length >= 3 && $length <= 300;
					},
				),
			),
		)
	);
}

// WordPress lets any website call its REST routes from a browser, so turn away sites that aren't listed.
// Scripts can send any Origin or none, so this doesn't stop them.
function ats_origin_allowed() {
	$origin = get_http_origin();
	if ( ! $origin ) {
		return true;
	}
	$allowed = array_merge(
		array( ats_host( home_url() ), ats_host( site_url() ) ),
		explode( "\n", ats_get_settings()['allowed_domains'] )
	);
	if ( in_array( ats_host( $origin ), $allowed, true ) ) {
		return true;
	}
	return new WP_Error( 'ats_origin', 'This website is not allowed to use this chat.', array( 'status' => 403 ) );
}

// Up to 10 questions per visitor in 10 minutes. The IP is hashed, so no raw IPs are stored.
function ats_rate_limited() {
	$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
	$key   = 'ats_rl_' . md5( $ip );
	$count = (int) get_transient( $key );

	if ( $count >= 10 ) {
		return true;
	}
	set_transient( $key, $count + 1, 10 * MINUTE_IN_SECONDS );
	return false;
}

// Finds up to 4 published posts and pages that share words with the question.
function ats_search_content( $question ) {
	// Common words that would match almost any page.
	$skip  = array( 'the', 'and', 'are', 'you', 'your', 'for', 'can', 'does', 'what', 'when', 'where', 'how', 'with', 'have', 'this', 'that', 'there', 'any' );
	$words = preg_split( '/[^\p{L}\p{N}]+/u', mb_strtolower( $question ), -1, PREG_SPLIT_NO_EMPTY );
	$score = array(); // Post ID => how many of the words it matched.

	foreach ( array_unique( $words ) as $word ) {
		if ( mb_strlen( $word ) < 3 || in_array( $word, $skip, true ) ) {
			continue;
		}
		if ( mb_strlen( $word ) > 3 ) {
			$word = rtrim( $word, 's' ); // So "sundays" also finds "Sunday".
		}
		$ids = get_posts(
			array(
				'post_type'    => array( 'post', 'page' ),
				'post_status'  => 'publish',
				'has_password' => false,
				's'            => $word,
				'numberposts'  => 20,
				'fields'       => 'ids',
			)
		);
		foreach ( $ids as $id ) {
			$score[ $id ] = isset( $score[ $id ] ) ? $score[ $id ] + 1 : 1;
		}
	}
	arsort( $score ); // Best matches first.

	$results = array();
	foreach ( array_keys( $score ) as $id ) {
		$text = wp_strip_all_tags( strip_shortcodes( get_post_field( 'post_content', $id ) ) );
		if ( '' === trim( $text ) ) {
			continue; // Skips pages like the chat page, which is only a shortcode.
		}
		$results[] = array(
			'title' => html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ),
			'url'   => get_permalink( $id ),
			'text'  => wp_trim_words( $text, 300 ), // Keeps the Claude call cheap later.
		);
		if ( count( $results ) >= 4 ) {
			break;
		}
	}
	return $results;
}

// Sends the question and the matching pages to Claude. Returns the answer text, or a WP_Error.
function ats_ask_claude( $question, $matches ) {
	$settings = ats_get_settings();
	$model    = $settings['model'];

	$pages = '';
	foreach ( $matches as $match ) {
		$pages .= "<page>\n<title>{$match['title']}</title>\n{$match['text']}\n</page>\n";
	}

	$headers = array(
		'content-type'      => 'application/json',
		'x-api-key'         => ats_api_key(),
		'anthropic-version' => '2026-10-21',
	);
	$body    = array(
		'model'         => $model,
		'max_tokens'    => 4000, // Includes Claude's thinking, so leave room.
		'output_config' => array( 'effort' => 'low' ),
		'system'        => 'You answer questions from visitors to a website. Use only the pages given to you. If they do not contain the answer, say you could not find it on this site. Answer in a few short sentences of plain text, with no markdown.',
		'messages'      => array(
			array( 'role' => 'user', 'content' => $pages . "\nQuestion: " . $question ),
		),
	);

	// If Opus declines a question, Anthropic retries it on another model. Haiku has no such option.
	if ( 'claude-opus-5-5' === $model ) {
		$headers['anthropic-beta'] = 'server-side-fallback-2026-07-01';
		$body['fallbacks']         = 'default';
	}

	$response = wp_remote_post(
		'https://api.anthropic.com/v1/messages',
		array(
			'timeout' => 60, // WordPress gives up after 5 seconds otherwise.
			'headers' => $headers,
			'body'    => wp_json_encode( $body ),
		)
	);

	// Visitors get a plain message. The real reason goes to the error log.
	$failed = new WP_Error( 'ats_api_error', 'The assistant is unavailable right now. Please try again later.', array( 'status' => 502 ) );

	if ( is_wp_error( $response ) ) {
		error_log( 'Ask This Site: ' . $response->get_error_message() );
		return $failed;
	}
	$code = wp_remote_retrieve_response_code( $response );
	$data = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( 200 !== $code || ! is_array( $data ) ) {
		error_log( 'Ask This Site: API error ' . $code . ' ' . ( $data['error']['message'] ?? '' ) );
		return $failed;
	}

	ats_record_spend( $data['usage'] ?? array(), $model );

	// A refusal still comes back as a success, so check it before reading the text.
	if ( 'refusal' === ( $data['stop_reason'] ?? '' ) ) {
		return "I can't help with that question.";
	}

	$answer = '';
	foreach ( $data['content'] as $block ) {
		if ( 'text' === $block['type'] ) {
			$answer .= $block['text'];
		}
	}
	return '' === trim( $answer ) ? $failed : trim( $answer );
}

// Claude spend this month, in dollars. Each month gets its own option.
function ats_spend_key() {
	return 'ats_spend_' . wp_date( 'Y-m' );
}

function ats_month_spend() {
	return (float) get_option( ats_spend_key(), 0 );
}

// Adds the cost of one API reply to this month's total.
function ats_record_spend( $usage, $model ) {
	$models = ats_models();
	$total  = 0;
	// With a fallback, each attempt is listed in iterations. The top-level counts only cover the last one.
	$attempts = ! empty( $usage['iterations'] ) ? $usage['iterations'] : array( $usage );

	foreach ( $attempts as $attempt ) {
		$id = $attempt['model'] ?? $model;
		// A fallback model that isn't in the list is priced a bit high, so the cap stays safe.
		$price  = $models[ $id ] ?? array( 'input' => 5.00, 'output' => 25.00 );
		$total += ( ( $attempt['input_tokens'] ?? 0 ) * $price['input'] + ( $attempt['output_tokens'] ?? 0 ) * $price['output'] ) / 1000000;
	}

	update_option( ats_spend_key(), ats_month_spend() + $total, false );
}


function ats_handle_question( WP_REST_Request $request ) {
	if ( ats_rate_limited() ) {
		return new WP_Error( 'ats_rate_limited', 'Too many questions. Please wait a few minutes and try again.', array( 'status' => 429 ) );
	}

	$question = $request->get_param( 'question' );

		$matches = ats_search_content( $question );
	$sources = array();
	foreach ( $matches as $match ) {
		$sources[] = array( 'title' => $match['title'], 'url' => $match['url'] );
	}

	if ( empty( $matches ) ) {
		$answer = "I couldn't find anything about that on this site."; // No call, no cost.
	} elseif ( '' === ats_api_key() ) {
		// Demo mode: a labeled sample built from the best match, with no API call.
		$answer = 'Demo answer (no AI yet). From "' . $matches[0]['title'] . '": ' . wp_trim_words( $matches[0]['text'], 30, '…' );
	} elseif ( ats_month_spend() >= (float) ats_get_settings()['monthly_cap'] ) {
		$answer = 'AI answers are paused for now. These pages may help.'; // Cap reached, so no call.	
	} else {
		$answer = ats_ask_claude( $question, $matches );
		if ( is_wp_error( $answer ) ) {
			return $answer;
		}
	}

	return rest_ensure_response(
		array(
			'answer'  => $answer,
			'sources' => $sources,
			'mode'    => ats_api_key() ? 'ai' : 'test',
		)
	);
}