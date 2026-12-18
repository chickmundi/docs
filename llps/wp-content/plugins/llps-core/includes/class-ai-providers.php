<?php
/**
 * Pluggable AI providers. All calls are server-side; keys never reach the browser.
 *
 * Key lookup order: LLPS_AI_API_KEY constant (wp-config.php, recommended),
 * then the key saved on the AI assistant settings screen.
 *
 * Add a provider with the `llps_ai_providers` filter: return an instance of a
 * class implementing LLPS_AI_Provider.
 */

defined( 'ABSPATH' ) || exit;

interface LLPS_AI_Provider {
	/**
	 * @param string $system   System prompt.
	 * @param array  $messages [ ['role' => 'user'|'assistant', 'content' => string], ... ]
	 * @param array  $tools    [ ['name' => , 'description' => , 'schema' => JSON schema array], ... ]
	 * @return array|WP_Error  ['text' => string, 'tool' => null|['id','name','args'], 'usage' => ['in'=>int,'out'=>int], 'raw' => mixed]
	 */
	public function chat( string $system, array $messages, array $tools = array() );

	/** Second call after a tool ran: feed the result back and get the final reply. */
	public function continue_after_tool( string $system, array $messages, array $tools, array $first, string $tool_result );

	public function label(): string;

	public function default_model(): string;
}

abstract class LLPS_AI_Base {

	protected string $key;
	protected string $model;
	protected int $max_tokens;
	protected float $temperature;

	public function __construct( string $key, string $model, int $max_tokens = 600, float $temperature = 0.3 ) {
		$this->key         = $key;
		$this->model       = $model ?: $this->default_model();
		$this->max_tokens  = $max_tokens;
		$this->temperature = $temperature;
	}

	abstract public function default_model(): string;

	protected function post( string $url, array $headers, array $body ) {
		$res = wp_remote_post(
			$url,
			array(
				'timeout' => 30,
				'headers' => array_merge( array( 'Content-Type' => 'application/json' ), $headers ),
				'body'    => wp_json_encode( $body ),
			)
		);
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$code = wp_remote_retrieve_response_code( $res );
		$json = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( $code >= 300 || ! is_array( $json ) ) {
			$msg = is_array( $json ) ? ( $json['error']['message'] ?? wp_json_encode( $json['error'] ?? $json ) ) : 'HTTP ' . $code;
			return new WP_Error( 'llps_ai_http', 'AI provider error: ' . $msg, array( 'status' => $code ) );
		}
		return $json;
	}
}

class LLPS_AI_Anthropic extends LLPS_AI_Base implements LLPS_AI_Provider {

	public function label(): string {
		return 'Anthropic Claude';
	}

	public function default_model(): string {
		return 'claude-haiku-5-5';
	}

	private function tools( array $tools ): array {
		return array_map(
			static fn( $t ) => array( 'name' => $t['name'], 'description' => $t['description'], 'input_schema' => $t['schema'] ),
			$tools
		);
	}

	private function request( string $system, array $messages, array $tools ) {
		$body = array(
			'model'       => $this->model,
			'max_tokens'  => $this->max_tokens,
			'temperature' => $this->temperature,
			'system'      => $system,
			'messages'    => $messages,
		);
		if ( $tools ) {
			$body['tools'] = $this->tools( $tools );
		}
		$json = $this->post( 'https://api.anthropic.com/v1/messages', array( 'x-api-key' => $this->key, 'anthropic-version' => '2023-06-01' ), $body );
		if ( is_wp_error( $json ) ) {
			return $json;
		}
		$text = '';
		$tool = null;
		foreach ( $json['content'] ?? array() as $block ) {
			if ( 'text' === $block['type'] ) {
				$text .= $block['text'];
			} elseif ( 'tool_use' === $block['type'] && ! $tool ) {
				$tool = array( 'id' => $block['id'], 'name' => $block['name'], 'args' => (array) $block['input'] );
			}
		}
		return array(
			'text'  => trim( $text ),
			'tool'  => $tool,
			'usage' => array( 'in' => (int) ( $json['usage']['input_tokens'] ?? 0 ), 'out' => (int) ( $json['usage']['output_tokens'] ?? 0 ) ),
			'raw'   => $json['content'] ?? array(),
		);
	}

	public function chat( string $system, array $messages, array $tools = array() ) {
		return $this->request( $system, $messages, $tools );
	}

	public function continue_after_tool( string $system, array $messages, array $tools, array $first, string $tool_result ) {
		$messages[] = array( 'role' => 'assistant', 'content' => $first['raw'] );
		$messages[] = array(
			'role'    => 'user',
			'content' => array( array( 'type' => 'tool_result', 'tool_use_id' => $first['tool']['id'], 'content' => $tool_result ) ),
		);
		return $this->request( $system, $messages, $tools );
	}
}

class LLPS_AI_OpenAI extends LLPS_AI_Base implements LLPS_AI_Provider {

	public function label(): string {
		return 'OpenAI';
	}

	public function default_model(): string {
		return 'gpt-5.4-mini';
	}

	private function request( array $messages, array $tools ) {
		$body = array(
			'model'                 => $this->model,
			'messages'              => $messages,
			'max_completion_tokens' => $this->max_tokens,
		);
		if ( $tools ) {
			$body['tools'] = array_map(
				static fn( $t ) => array( 'type' => 'function', 'function' => array( 'name' => $t['name'], 'description' => $t['description'], 'parameters' => $t['schema'] ) ),
				$tools
			);
		}
		$json = $this->post( 'https://api.openai.com/v1/chat/completions', array( 'Authorization' => 'Bearer ' . $this->key ), $body );
		if ( is_wp_error( $json ) ) {
			return $json;
		}
		$msg  = $json['choices'][0]['message'] ?? array();
		$tool = null;
		if ( ! empty( $msg['tool_calls'][0] ) ) {
			$c    = $msg['tool_calls'][0];
			$tool = array( 'id' => $c['id'], 'name' => $c['function']['name'], 'args' => (array) json_decode( $c['function']['arguments'] ?? '{}', true ) );
		}
		return array(
			'text'  => trim( (string) ( $msg['content'] ?? '' ) ),
			'tool'  => $tool,
			'usage' => array( 'in' => (int) ( $json['usage']['prompt_tokens'] ?? 0 ), 'out' => (int) ( $json['usage']['completion_tokens'] ?? 0 ) ),
			'raw'   => $msg,
		);
	}

	public function chat( string $system, array $messages, array $tools = array() ) {
		array_unshift( $messages, array( 'role' => 'system', 'content' => $system ) );
		return $this->request( $messages, $tools );
	}

	public function continue_after_tool( string $system, array $messages, array $tools, array $first, string $tool_result ) {
		array_unshift( $messages, array( 'role' => 'system', 'content' => $system ) );
		$messages[] = $first['raw'];
		$messages[] = array( 'role' => 'tool', 'tool_call_id' => $first['tool']['id'], 'content' => $tool_result );
		return $this->request( $messages, $tools );
	}
}

final class LLPS_AI {

	const OPTION = 'llps_ai';

	public static function defaults(): array {
		return array(
			'enabled'      => 'yes',
			'provider'     => 'anthropic',
			'model'        => '',
			'api_key'      => '',
			'max_tokens'   => 600,
			'temperature'  => 0.3,
			'welcome'      => 'Hello! Welcome to LLPS. How can we help transform or maintain your property today?',
			'suggestions'  => "Book a service\nWhat services do you offer?\nWhich areas do you serve?\nTalk to our team",
			'extra_rules'  => '',
			'rate_hour'    => 30,
			'max_chars'    => 800,
			'log'          => 'yes',
			'retention'    => 90,
			'monthly_cap'  => 2000000,
		);
	}

	public static function get( string $key ) {
		$o = get_option( self::OPTION, array() );
		$d = self::defaults();
		return ( isset( $o[ $key ] ) && '' !== $o[ $key ] ) ? $o[ $key ] : ( $d[ $key ] ?? '' );
	}

	public static function api_key(): string {
		if ( defined( 'LLPS_AI_API_KEY' ) && LLPS_AI_API_KEY ) {
			return (string) LLPS_AI_API_KEY;
		}
		return (string) self::get( 'api_key' );
	}

	public static function providers(): array {
		return apply_filters(
			'llps_ai_providers',
			array(
				'anthropic' => 'LLPS_AI_Anthropic',
				'openai'    => 'LLPS_AI_OpenAI',
			)
		);
	}

	public static function provider(): ?LLPS_AI_Provider {
		$key = self::api_key();
		if ( '' === $key ) {
			return null;
		}
		$map   = self::providers();
		$class = $map[ self::get( 'provider' ) ] ?? reset( $map );
		if ( ! class_exists( $class ) ) {
			return null;
		}
		return new $class( $key, (string) self::get( 'model' ), (int) self::get( 'max_tokens' ), (float) self::get( 'temperature' ) );
	}

	/** Track token usage per month for the admin usage screen and the monthly cap. */
	public static function track( array $usage ): void {
		$month         = gmdate( 'Y-m' );
		$all           = get_option( 'llps_ai_usage', array() );
		$all[ $month ] = array(
			'in'       => (int) ( $all[ $month ]['in'] ?? 0 ) + (int) $usage['in'],
			'out'      => (int) ( $all[ $month ]['out'] ?? 0 ) + (int) $usage['out'],
			'requests' => (int) ( $all[ $month ]['requests'] ?? 0 ) + 1,
		);
		update_option( 'llps_ai_usage', array_slice( $all, -12, null, true ), false );
	}

	public static function over_cap(): bool {
		$u   = get_option( 'llps_ai_usage', array() )[ gmdate( 'Y-m' ) ] ?? array();
		$cap = (int) self::get( 'monthly_cap' );
		return $cap > 0 && ( (int) ( $u['in'] ?? 0 ) + (int) ( $u['out'] ?? 0 ) ) >= $cap;
	}
}
