<?php
/**
 * アシスタント検証ラッパー（glue のみ・検証ロジックは持たない）
 *
 * 製品（QA Assistants / QA ZERO）の配布 ZIP に同梱されている検証エンジン
 * （QAHM_Assistant_Schema_Validator）を WordPress 無しで呼び出すだけの薄いラッパー。
 * スキーマも判定ロジックも製品側が正本で、このファイルは「読み込んで呼ぶ」以上の
 * ことをしない（検査の判定はホスト側の PHP に一本化されている）。
 *
 * 使い方:
 *   php validate.php <展開した製品ZIPのパス> <アシスタントのフォルダ>
 *
 * 例:
 *   php validate.php ./qa-heatmap-analytics ./my-assistant
 *
 * 終了コード: 0 = VALID / 1 = INVALID / 2 = 使い方の誤り・検証エンジンが壊れている
 *
 * 見るもの（製品の検証エンジンが持つ検査を全部呼ぶ）:
 *   1. manifest.json の構造（E_SCHEMA_*）と参照の整合（E_REF_*）
 *        ＝goto の飛び先・未宣言の変数・データ源/表/グラフの参照・計算式の文法・
 *          テンプレートの書き間違い・新しい書き方に要る min_core_version の宣言
 *          （仕様 2.25.1 からの製品＝読まずに既存の列を上書きする行の変換
 *            E_REF_COLUMN_OVERWRITE／2.25.2 から＝値が必ず消える変数名の衝突
 *            E_REF_VAR_COLLISION も。判定は製品側＝このファイルは呼ぶだけ）
 *   2. 翻訳（lang/*.json）＝`t:` キーの欠落・翻訳文の中のテンプレートの書き間違い
 *   3. パッケージ構成（E_PKG_*）＝許可外のファイル・スタブ PHP の形・アイコンの形式
 *   4. ZIP を入れるときの確かめ（QAHM_Assistant_Guard）＝PHP のヘッダーの Update URI・
 *      Version と manifest の version の一致 ほか。製品がこの確かめを持つ世代のときだけ
 *      製品のコードで判定する（通らない物は、その製品には入らない＝INVALID）。
 *      持たない世代の製品では、確かめの条件のうち Update URI（無い・https でない・
 *      wordpress.org のアドレス）・Version の食い違い・入れられないファイル・名前の形を
 *      注意として出す（判定は VALID のまま。条件は製品の class-qahm-assistant-guard.php と同じ）。
 *   5. 製品の検証エンジンが返す注意（warnings。例 W_REF_VAR_NEVER_SET）＝VALID／INVALID の
 *      判定は変えず、`!` の注意として出す（注意を返さない世代の製品では出ない）。
 * 見ないもの:
 *   QAL の中身（材料名・列名・集計の意味）。VALID は「壊れていない」であって
 *   「正しい」ではない（数字が正しいかは実データで確かめる）。
 *
 * 古い製品 ZIP（翻訳・パッケージ検査を持たない世代）を渡された場合は、その旨を
 * 表示したうえで構造検査だけで判定する（黙って縮退しない）。
 */

$argvv = $argv;
array_shift( $argvv );

if ( count( $argvv ) < 2 ) {
	fwrite( STDERR, "usage: php validate.php <plugin-zip-dir> <assistant-dir>\n" );
	fwrite( STDERR, "  plugin-zip-dir: 製品ZIPを展開したフォルダ（中に vendor/ と assistant-schema/ がある階層）\n" );
	fwrite( STDERR, "  assistant-dir : manifest.json のあるフォルダ\n" );
	exit( 2 );
}

$plugin_dir    = rtrim( $argvv[0], "/\\" );
$assistant_dir = rtrim( $argvv[1], "/\\" );

// --- 検証エンジンの前提を自己点検する ------------------------------------
// 製品の validate() は「スキーマが読めない」とき fail-open（valid: true）を返す設計。
// 壊れた検証エンジンが「VALID」と言うのを防ぐため、呼ぶ前に前提を確かめる。
// （これは検証ロジックではなく、glue が自分の足場を確認しているだけ）
$autoload    = $plugin_dir . '/vendor/autoload.php';
$validator   = $plugin_dir . '/class-qahm-assistant-schema-validator.php';
$schema_dir  = $plugin_dir . '/assistant-schema';
$root_schema = $schema_dir . '/manifest.schema.json';

function engine_broken( $why ) {
	fwrite( STDERR, "ERROR: 検証エンジンが壊れています（この状態の VALID は信用できません）\n" );
	fwrite( STDERR, "       $why\n" );
	fwrite( STDERR, "       製品ZIPを展開し直してください。\n" );
	exit( 2 );
}

foreach ( array( $autoload, $validator, $root_schema ) as $needed ) {
	if ( ! file_exists( $needed ) ) {
		engine_broken( "見つかりません: $needed" );
	}
}

$definitions = glob( $schema_dir . '/definitions/*.json' );
if ( empty( $definitions ) ) {
	engine_broken( "スキーマの部品がありません: $schema_dir/definitions/*.json" );
}

// 検証クラスは WordPress 前提のガードを持つので、CLI 用に定数だけ用意する。
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', $plugin_dir );
}

require $autoload;
require $validator;

// --- セルフテスト：既知の壊れた manifest を本当に弾けるか ------------------
// 弾けないなら、エンジンが fail-open している（＝以降の VALID は無意味）。
$canary = array( 'id' => 'qa-assistant-canary', 'version' => '1.0.0.0', 'name' => 123, 'scenes' => array( 'start' => array() ) );
$canary_res = QAHM_Assistant_Schema_Validator::validate( $canary );
if ( ! empty( $canary_res['valid'] ) ) {
	engine_broken( 'セルフテスト失敗＝明らかに壊れた manifest を VALID と判定しました（スキーマの部品欠落・fail-open の疑い）。' );
}

// --- エンジンの世代を見る（参照の整合・翻訳・パッケージ検査を持っているか） -----
// 参照の整合（E_REF_* 全種）と翻訳を validate() に渡す口、そしてパッケージ検査は、
// 製品の検証エンジンが 2026-08 に得たもの。古い製品 ZIP には
// 無いので、無い検査を「やった」ことにしないよう、ここで有無を見て表示に出す。
// （load_translations の有無が世代の目印。参照検査の有無もこれで判定する）
$has_ref_checks = method_exists( 'QAHM_Assistant_Schema_Validator', 'load_translations' );
$has_package    = method_exists( 'QAHM_Assistant_Schema_Validator', 'validate_package' );

// --- manifest を読んで、製品の検証器に渡す ---------------------------------
$manifest_path = $assistant_dir . '/manifest.json';
if ( ! file_exists( $manifest_path ) ) {
	fwrite( STDERR, "ERROR: manifest.json がありません: $manifest_path\n" );
	exit( 2 );
}

$json = file_get_contents( $manifest_path );
if ( null === json_decode( $json ) ) {
	fwrite( STDERR, "ERROR: manifest.json が JSON として壊れています: " . json_last_error_msg() . "\n" );
	exit( 1 );
}

// slug ＝ アシスタントのフォルダ名（製品側と同じ約束：manifest の id・スタブ PHP 名と一致する）。
$real_dir = realpath( $assistant_dir );
$slug     = basename( false !== $real_dir ? $real_dir : $assistant_dir );

$notes = array();

// 1+2. manifest（構造＋参照の整合）と翻訳。翻訳は製品側の load_translations() で読む（複製しない）。
$translations = null;
if ( $has_ref_checks ) {
	$translations = QAHM_Assistant_Schema_Validator::load_translations( $assistant_dir );
	if ( null === $translations ) {
		$notes[] = 'lang/*.json が見つからないため、翻訳キー（t:）の検査と翻訳文のテンプレート検査は行われていません（翻訳は ja/en の両方を作る）。';
	}
	$res = QAHM_Assistant_Schema_Validator::validate( $json, $translations );
} else {
	$notes[] = 'この製品 ZIP の検証エンジンは古い世代です＝参照の整合（goto の飛び先・未宣言の変数・翻訳キーの欠落）は検査されていません。構造だけの判定です。';
	$res = QAHM_Assistant_Schema_Validator::validate( $json );
}

// 3. パッケージ構成。ホスト側は既定で「警告のみ（一覧から消さない）」だが、配布前に
//    直すのが筋なので、ここでは不合格として扱う（理由は同じ E_PKG_* で表示する）。
$pkg = null;
if ( $has_package ) {
	$pkg = QAHM_Assistant_Schema_Validator::validate_package( $assistant_dir, $slug );
} else {
	$notes[] = 'この製品 ZIP の検証エンジンはパッケージ検査を持たない世代です＝ファイル構成（許可外のファイル・スタブ PHP の形・アイコン）は検査されていません。';
}

// 4. ZIP を入れるときの確かめ。製品が持っていれば製品のコードをそのまま呼ぶ（条件は複製しない）。
//    WordPress の関数は、このクラスが呼ぶ物だけを最小の形で用意する。
$guard_file   = $plugin_dir . '/class-qahm-assistant-guard.php';
$has_guard    = file_exists( $guard_file );
$guard_errors = array();
if ( $has_guard ) {
	if ( ! class_exists( 'WP_Error' ) ) {
		class WP_Error {
			private $code;
			private $message;
			public function __construct( $code = '', $message = '' ) {
				$this->code    = $code;
				$this->message = $message;
			}
			public function get_error_code() {
				return $this->code;
			}
			public function get_error_message() {
				return $this->message;
			}
		}
	}
	if ( ! function_exists( 'is_wp_error' ) ) {
		function is_wp_error( $thing ) {
			return $thing instanceof WP_Error;
		}
	}
	if ( ! function_exists( '__' ) ) {
		function __( $text ) {
			return $text;
		}
	}
	if ( ! function_exists( 'add_filter' ) ) {
		function add_filter() {
			return true;
		}
	}
	if ( ! function_exists( 'add_action' ) ) {
		function add_action() {
			return true;
		}
	}
	if ( ! function_exists( 'esc_url_raw' ) ) {
		function esc_url_raw( $url ) {
			return trim( $url );
		}
	}
	if ( ! function_exists( 'wp_parse_url' ) ) {
		function wp_parse_url( $url, $component = -1 ) {
			return parse_url( $url, $component );
		}
	}
	try {
		require_once $guard_file;
		$guard_res = QAHM_Assistant_Guard::check_dir( false !== $real_dir ? $real_dir : $assistant_dir, $slug );
		if ( is_wp_error( $guard_res ) ) {
			$guard_errors[] = array(
				'code'    => $guard_res->get_error_code(),
				'message' => $guard_res->get_error_message(),
			);
		}
	} catch ( \Throwable $e ) {
		// 確かめられなかったのを「通った」ことにしない。
		$has_guard = false;
		$notes[]   = 'ZIP を入れるときの確かめを動かせませんでした（' . $e->getMessage() . '）。この製品に入るかは、実際に入れて確かめてください。';
	}
} else {
	// 確かめを持たない製品＝判定は変えず、新しい製品で止まる形を注意として出す。
	// 条件は製品の class-qahm-assistant-guard.php（SLUG_RE・LANG_RE・top_files・read_headers・
	// is_allowed_update_uri）と同じ。確かめを持つ製品では、製品のコードそのものが判定する（上の分岐）。
	$stub_head = (string) @file_get_contents( $assistant_dir . '/' . $slug . '.php', false, null, 0, 8192 );
	$manifest  = json_decode( $json, true );

	// 名前の形（qa-assistant- のあとに英小文字・数字・- を 1〜51 字＝全体で 64 字まで）。
	if ( 1 !== preg_match( '/\Aqa-assistant-[a-z0-9-]{1,51}\z/', $slug ) ) {
		$notes[] = 'アシスタントの名前（フォルダ名）「' . $slug . '」は、新しい製品では使えない形です＝qa-assistant- で始まり、英小文字・数字・- だけで全体 64 字まで。この製品には入りますが、新しい製品では ZIP のアップロードが途中で止まります。';
	}

	// 入れられないファイル（置けるのは <名前>.php・manifest.json・icon.png・lang/ の 2 文字の言語の .json だけ）。
	$bad_files = array();
	$top_list  = @scandir( $assistant_dir );
	if ( false !== $top_list ) {
		foreach ( array_diff( $top_list, array( '.', '..' ) ) as $name ) {
			$path = $assistant_dir . '/' . $name;
			if ( is_link( $path ) ) {
				$bad_files[] = $name;
				continue;
			}
			if ( 'lang' === $name && is_dir( $path ) ) {
				$lang_list = @scandir( $path );
				$langs     = ( false === $lang_list ) ? array() : array_diff( $lang_list, array( '.', '..' ) );
				if ( empty( $langs ) ) {
					$bad_files[] = 'lang/';
				}
				foreach ( $langs as $lang ) {
					$lp = $path . '/' . $lang;
					if ( 1 !== preg_match( '/\A[a-z]{2}\.json\z/', $lang ) || is_link( $lp ) || ! is_file( $lp ) ) {
						$bad_files[] = 'lang/' . $lang;
					}
				}
				continue;
			}
			if ( ! in_array( $name, array( $slug . '.php', 'manifest.json', 'icon.png' ), true ) || ! is_file( $path ) ) {
				$bad_files[] = $name;
			}
		}
	}
	if ( ! empty( $bad_files ) ) {
		$notes[] = '新しい製品では入れられないファイルがあります＝' . implode( '・', $bad_files ) . '。置けるのは ' . $slug . '.php・manifest.json・icon.png・lang/ の 2 文字の言語の .json（ja.json・en.json など）だけです。この製品には入りますが、新しい製品では ZIP のアップロードが途中で止まります。';
	}

	// Update URI（WordPress と同じ読み方＝先頭 8 KB・同じ正規表現・同じ後始末）。
	$update_uri = '';
	if ( preg_match( '/^(?:[ \t]*<\?php)?[ \t\/*#@]*Update URI:(.*)$/mi', str_replace( "\r", "\n", $stub_head ), $m ) && $m[1] ) {
		$update_uri = trim( preg_replace( '/\s*(?:\*\/|\?>).*/', '', $m[1] ) );
	}
	if ( '' !== $stub_head && '' === $update_uri ) {
		$notes[] = 'PHP のヘッダーに Update URI の行がありません。この製品には入りますが、新しい製品では ZIP のアップロードが途中で止まります（足す行＝ * Update URI: https://example.com/' . $slug . '）。';
	} elseif ( '' !== $update_uri ) {
		$uri_scheme = parse_url( $update_uri, PHP_URL_SCHEME );
		$uri_host   = parse_url( $update_uri, PHP_URL_HOST );
		$uri_ok     = is_string( $uri_scheme ) && 'https' === strtolower( $uri_scheme ) && is_string( $uri_host ) && '' !== $uri_host;
		if ( $uri_ok ) {
			$uri_host = strtolower( rtrim( $uri_host, '.' ) );
			foreach ( array( 'wordpress.org', 'w.org' ) as $wporg ) {
				if ( $wporg === $uri_host || substr( $uri_host, -strlen( '.' . $wporg ) ) === '.' . $wporg ) {
					$uri_ok = false;
				}
			}
		}
		if ( ! $uri_ok ) {
			$notes[] = 'PHP のヘッダーの Update URI（' . $update_uri . '）は、新しい製品では使えません＝https で始まる、wordpress.org 以外のアドレスにします。この製品には入りますが、新しい製品では ZIP のアップロードが途中で止まります（直す行＝ * Update URI: https://example.com/' . $slug . '）。';
		}
	}

	if ( isset( $manifest['version'] ) && preg_match( '/^[ \t\/*#@]*Version:[ \t]*(\S+)/mi', $stub_head, $m ) && $m[1] !== $manifest['version'] ) {
		$notes[] = 'PHP のヘッダーの Version（' . $m[1] . '）と manifest.json の version（' . $manifest['version'] . '）が違います。この製品には入りますが、新しい製品では ZIP のアップロードが途中で止まります。';
	}
}

// --- 結果を表示する ---------------------------------------------------------
echo "manifest  : $manifest_path\n";
echo "slug      : $slug\n";
echo "validator : $validator\n";
echo 'schema    : ' . $root_schema . ' ＋ definitions ' . count( $definitions ) . " 本\n";
echo 'checks    : 構造(E_SCHEMA_*)'
	. ( $has_ref_checks ? ' ＋ 参照の整合(E_REF_*) ＋ 翻訳(lang/*.json)' : '（参照の整合は見ない世代）' )
	. ( $has_package ? ' ＋ パッケージ構成(E_PKG_*)' : '' )
	. ( $has_guard ? ' ＋ ZIP を入れるときの確かめ' : '' ) . "\n\n";

$caveat = <<<TXT
※ VALID は「壊れていない」であって「正しい」ではありません。
   この検証が見ていないもの:
   - QAL の中身（材料名・列名・集計の意味）
     例: 「セッション内の PV 番号」（連番）を合計して PV として表示しても VALID になります。
   数字が正しいかは、実データで確かめてください。
TXT;

// canary（セルフテスト）が fail-open を検知するのが第一の守り。unverified も直接見て二重にする
// （残る窓＝無傷の束で validate 中に Throwable が出たときの静かな合格を、ここで拒否する）。
if ( ! empty( $res['unverified'] ) ) {
	fwrite( STDERR, "ERROR: 検証エンジンが検証を実行できていません（unverified）。製品 ZIP を展開し直してください。\n" );
	exit( 2 );
}

$errors     = ( isset( $res['errors'] ) && is_array( $res['errors'] ) ) ? $res['errors'] : array();
$pkg_errors = ( null !== $pkg && isset( $pkg['errors'] ) && is_array( $pkg['errors'] ) ) ? $pkg['errors'] : array();
$all_ok     = ! empty( $res['valid'] ) && ( null === $pkg || ! empty( $pkg['valid'] ) ) && empty( $guard_errors );

// 5. 製品の検証エンジンが返す注意（warnings）。判定（$all_ok）には入れず、`!` の注意として出す。
$warnings = ( isset( $res['warnings'] ) && is_array( $res['warnings'] ) ) ? $res['warnings'] : array();
foreach ( $warnings as $w ) {
	$w_code = isset( $w['code'] ) ? $w['code'] : '(no code)';
	$w_path = isset( $w['path'] ) && '' !== $w['path'] ? $w['path'] : '(root)';
	$w_msg  = isset( $w['message'] ) ? $w['message'] : '';
	$w_note = '製品の検証エンジンの注意（VALID／INVALID の判定は変わりません）＝[' . $w_code . '] ' . $w_path . "\n    " . $w_msg;
	if ( ! empty( $w['did_you_mean'] ) ) {
		$w_note .= "\n    did you mean: " . $w['did_you_mean'];
	}
	$notes[] = $w_note;
}

function print_error( $e, $kind ) {
	$code = isset( $e['code'] ) ? $e['code'] : '(no code)';
	$path = isset( $e['path'] ) && '' !== $e['path'] ? $e['path'] : '(root)';
	$msg  = isset( $e['message'] ) ? $e['message'] : '';
	echo "  [$code] $kind$path\n";
	echo "      $msg\n";
	if ( ! empty( $e['did_you_mean'] ) ) {
		echo '      did you mean: ' . $e['did_you_mean'] . "\n";
	}
	echo "\n";
}

function print_notes( $notes ) {
	foreach ( $notes as $n ) {
		echo "! $n\n";
	}
	if ( ! empty( $notes ) ) {
		echo "\n";
	}
}

if ( $all_ok ) {
	echo "VALID\n\n";
	print_notes( $notes );
	echo $caveat . "\n";
	exit( 0 );
}

echo 'INVALID (manifest ' . count( $errors ) . ' / package ' . count( $pkg_errors ) . ' / install ' . count( $guard_errors ) . ")\n\n";

foreach ( $errors as $e ) {
	print_error( $e, '' );
}
foreach ( $pkg_errors as $e ) {
	print_error( $e, 'package:' );
}
foreach ( $guard_errors as $e ) {
	print_error( $e, 'install:' );
	if ( 'qahm_assistant_guard_update_uri' === $e['code'] ) {
		echo "      足す行＝ * Update URI: https://example.com/$slug\n\n";
	}
}

print_notes( $notes );
echo $caveat . "\n";
exit( 1 );
