<?php
namespace InferenceWorks\CategoryMerchandising;

defined( 'ABSPATH' ) || exit;

/** Local SDK state. Never cache entitlement across requests. */
final class Licensing {

	public static function sdk(): ?\Freemius {
		return function_exists( 'iwcat_fs' ) ? iwcat_fs() : null;
	}

	public static function can_use_pro(): bool {
		$sdk = self::sdk();
		return $sdk && $sdk->is_premium() && $sdk->can_use_premium_code()
			&& ( $sdk->is_trial() || $sdk->has_active_valid_license() );
	}

	/** @return array{edition:string,plan:string,trial:bool,expired:bool,configured:bool} */
	public static function state(): array {
		$sdk = self::sdk();
		$state = array( 'edition' => 'free', 'plan' => '', 'trial' => false, 'expired' => false, 'configured' => null !== $sdk );
		if ( ! $sdk ) { return $state; }
		$state['trial'] = (bool) $sdk->is_trial();
		$license = $sdk->_get_license();
		$state['expired'] = ! $state['trial'] && is_object( $license ) && $license->is_expired();
		if ( self::can_use_pro() ) {
			$state['edition'] = 'pro';
			$plan = $sdk->get_plan();
			$state['plan'] = is_object( $plan ) && isset( $plan->title ) && is_string( $plan->title ) ? $plan->title : 'Pro';
		}
		return $state;
	}
}
