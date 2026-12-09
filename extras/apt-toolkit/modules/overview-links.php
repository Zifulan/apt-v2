<?php
/**
 * Pages → Overview links: links the meetings, documents and outside bodies the
 * Overview of APT Cooperation page mentions, checks the links it already has,
 * and compares a new edition (PDF) with the page.
 *
 * Links are added inside the page's existing text; nothing else on the page
 * changes, and WordPress keeps a revision of each change.
 *
 * @package apt-toolkit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const APT_OVL_SLUG = 'overview-of-asean-plus-three-cooperation';

/** The Overview page, or null. */
function apt_ovl_page() {
	$p = get_page_by_path( APT_OVL_SLUG );
	return $p instanceof WP_Post ? $p : null;
}

/* ---------------------------------------------------------------- text */

/** Lower case, one spelling of "ASEAN Plus Three" ("apt") and of "Plus Three" ("+3"). */
function apt_ovl_norm( $s ) {
	$s = html_entity_decode( (string) $s, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$s = mb_strtolower( str_replace( array( '’', '‘', "'", "\xC2\xA0" ), array( '', '', '', ' ' ), $s ), 'UTF-8' ); // "Officials’ Meeting" reads as "officials meeting"
	$s = preg_replace( '/asean\s*plus\s*three|asean\s*\+\s*3|\bapt\b/u', 'apt', $s );
	$s = preg_replace( '/\s*plus\s*three|\s*\+\s*3/u', '+3', $s );
	$s = preg_replace( '/[^a-z0-9+() -]/u', ' ', $s );
	return trim( preg_replace( '/\s+/', ' ', $s ) );
}

function apt_ovl_ord_words() {
	return array( 'first', 'second', 'third', 'fourth', 'fifth', 'sixth', 'seventh', 'eighth', 'ninth', 'tenth', 'eleventh', 'twelfth', 'thirteenth', 'fourteenth', 'fifteenth', 'sixteenth', 'seventeenth', 'eighteenth', 'nineteenth', 'twentieth' );
}

/** Regex (no delimiters) for one ordinal: "28th", "Twenty-Eighth", "Ninth". */
function apt_ovl_ord_re() {
	$w = apt_ovl_ord_words();
	return '(?:\d{1,2}\s*(?:st|nd|rd|th)\b|(?:twenty|thirty|forty|fifty)[\s-]+(?:' . implode( '|', array_slice( $w, 0, 9 ) ) . ')\b|(?:' . implode( '|', $w ) . '|thirtieth|fortieth)\b)';
}

/** The first ordinal in $s as a number, else 0. */
function apt_ovl_ordinal( $s ) {
	$w = apt_ovl_ord_words();
	if ( preg_match( '/\b(\d{1,2})\s*(?:st|nd|rd|th)\b/i', $s, $m ) ) {
		return (int) $m[1];
	}
	if ( preg_match( '/\b(twenty|thirty|forty|fifty)[\s-]+(' . implode( '|', array_slice( $w, 0, 9 ) ) . ')\b/i', $s, $m ) ) {
		$tens = array( 'twenty' => 20, 'thirty' => 30, 'forty' => 40, 'fifty' => 50 );
		return $tens[ strtolower( $m[1] ) ] + array_search( strtolower( $m[2] ), $w, true ) + 1;
	}
	if ( preg_match( '/\b(' . implode( '|', $w ) . '|thirtieth|fortieth)\b/i', $s, $m ) ) {
		$x = strtolower( $m[1] );
		return 'thirtieth' === $x ? 30 : ( 'fortieth' === $x ? 40 : array_search( $x, $w, true ) + 1 );
	}
	return 0;
}

function apt_ovl_years( $s ) {
	preg_match_all( '/(?<!\d)(?:19|20)\d\d(?!\d)/', (string) $s, $m );
	return array_values( array_unique( $m[0] ) );
}

/* --------------------------------------------------------------- index */

/** Outside bodies the Overview names, longest first. */
function apt_ovl_external() {
	return array(
		'Chiang Mai Initiative Multilateralisation (CMIM)'  => 'https://amro-asia.org/about-amro/amro-and-the-cmim/',
		'ASEAN+3 Macroeconomic Research Office (AMRO)'      => 'https://www.amro-asia.org/',
		'ASEAN Plus Three Macroeconomic Research Office (AMRO)' => 'https://www.amro-asia.org/',
		"ASEAN Defence Ministers' Meeting-Plus (ADMM-Plus)" => 'https://admm.asean.org/',
		'ASEAN Plus Three Emergency Rice Reserve (APTERR)'  => 'https://www.apterr.org/',
		'Asian Bond Markets Initiative (ABMI)'              => 'https://asianbondsonline.adb.org/abmf/about-abmi.html',
		'ASEAN Regional Forum (ARF)'                        => 'https://aseanregionalforum.asean.org/',
		'East Asia Summit (EAS)'                            => 'https://eastasiasummit.asean.org/',
		'ASEAN Regional Forum'                              => 'https://aseanregionalforum.asean.org/',
		'East Asia Summit'                                  => 'https://eastasiasummit.asean.org/',
		'ADMM-Plus'                                         => 'https://admm.asean.org/',
		'APTERR'                                            => 'https://www.apterr.org/',
		'AMRO'                                              => 'https://www.amro-asia.org/',
		'CMIM'                                              => 'https://amro-asia.org/about-amro/amro-and-the-cmim/',
	);
}

/** More ways the Overview writes some mechanisms. */
function apt_ovl_extra_aliases() {
	return array(
		'APT Summit'          => array( 'ASEAN Plus Three Summit', 'APT Commemorative Summit', 'Summit' ),
		'APT FMM'             => array( "ASEAN Plus Three Foreign Ministers' Meeting", 'Foreign Ministers Meeting', 'FMM' ),
		'AEM+3'               => array( 'AEM Plus Three', 'AEM+3 Consultation', 'AEM-Plus Three Consultation' ),
		'AHMM+3'              => array( 'APT Health Ministers Meeting' ),
		'ALMM+3'              => array( 'APT Labour Ministers Meeting' ),
		'APT EMM (Education)' => array( 'APTEMM', 'APT Education Ministers Meeting' ),
		'NEAT'                => array( 'NEAT Country Coordinators Meeting', 'NEAT CCM', 'NEAT Annual Conference', 'Network of East Asian Think-Tanks' ),
		'EAF'                 => array( 'East Asia Forum' ),
	);
}

/** Categories and posts the linker looks in; cached, rebuilt when posts or categories change. */
function apt_ovl_index() {
	$idx = get_transient( 'apt_ovl_index_v1' );
	if ( is_array( $idx ) ) {
		return $idx;
	}
	$idx = array( 'mechs' => array(), 'alias' => array(), 'posts' => array(), 'keydocs' => array() );

	// Mechanisms and their categories (theme: inc/mechanisms.php).
	$rows = function_exists( 'apt_mech_compare' ) ? apt_mech_compare()['rows'] : array();
	$ext  = function_exists( 'apt_mech_external' ) ? apt_mech_external() : array();
	$extra = apt_ovl_extra_aliases();
	$allcats = array();
	foreach ( $rows as $row ) {
		list( $ref, $cat ) = $row;
		$cid = $cat ? (int) $cat->term_id : ( 'leader' === $ref['level'] && get_category( 41 ) ? 41 : 0 );
		$cats = $cid ? array_merge( array( $cid ), array_map( 'intval', (array) get_term_children( $cid, 'category' ) ) ) : array();
		$href = '';
		foreach ( $ext as $name => $e ) {
			if ( in_array( $name, $ref['names'], true ) || $name === $ref['label'] ) {
				$href = $e[0];
			}
		}
		$i = count( $idx['mechs'] );
		$idx['mechs'][] = array( 'label' => $ref['label'], 'level' => $ref['level'], 'cat' => $cid, 'cats' => $cats, 'href' => $href, 'informal' => false );
		$allcats = array_merge( $allcats, $cats );
		$names = array_merge( array( $ref['label'], $ref['full'] ), $ref['names'], isset( $extra[ $ref['label'] ] ) ? $extra[ $ref['label'] ] : array() );
		foreach ( $names as $n ) {
			$names[] = preg_replace( '/\s+(Consultation|Meeting)$/', '', $n );
			$names[] = trim( preg_replace( '/\s*\(.*?\)/', '', $n ) );
		}
		foreach ( array_unique( $names ) as $n ) {
			$k = apt_ovl_norm( $n );
			if ( strlen( $k ) < 3 ) {
				continue;
			}
			// Without a number, only names that can't be an ordinary phrase.
			$bare = 'leader' !== $ref['level'] && strlen( $k ) >= 5 && ( false !== strpos( $k, '+3' ) || preg_match( '/\bapt\b/', $k ) && str_word_count( $k ) >= 3 );
			foreach ( array( '', ' meeting', ' consultation', ' consultations' ) as $suffix ) {
				$idx['alias'][ $k . $suffix ] = array( $i, $bare );
			}
		}
	}
	// "Nth ASEAN Informal Summit": the summit posts whose title says informal.
	if ( $idx['mechs'] && 'leader' === $idx['mechs'][0]['level'] ) {
		$i = count( $idx['mechs'] );
		$idx['mechs'][] = array_merge( $idx['mechs'][0], array( 'label' => 'ASEAN Informal Summit', 'informal' => true ) );
		foreach ( array( 'asean informal summit', 'informal asean summit', 'informal summit' ) as $k ) {
			$idx['alias'][ $k ] = array( $i, false );
		}
	}

	// Key documents.
	$kd = array();
	foreach ( array( 'guiding-key-documents', 'work-plans-and-plans-of-action', 'agreements' ) as $slug ) {
		$c = get_category_by_slug( $slug );
		if ( $c ) {
			$kd = array_merge( $kd, array( (int) $c->term_id ), array_map( 'intval', (array) get_term_children( $c->term_id, 'category' ) ) );
		}
	}
	$allcats = array_values( array_unique( array_filter( array_merge( $allcats, $kd ) ) ) );
	$leader  = $idx['mechs'] && 'leader' === $idx['mechs'][0]['level'] ? $idx['mechs'][0]['cats'] : array();

	if ( $allcats ) {
		$q = new WP_Query( array( 'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => -1, 'category__in' => $allcats, 'no_found_rows' => true, 'update_post_meta_cache' => false, 'ignore_sticky_posts' => true, 'orderby' => 'date', 'order' => 'ASC', 'suppress_filters' => true ) );
		foreach ( $q->posts as $p ) {
			$t    = trim( html_entity_decode( wp_strip_all_tags( $p->post_title ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
			$cats = array_map( 'intval', wp_get_post_categories( $p->ID ) );
			$rank = preg_match( "/chair\w*['’]?s statement/i", $t ) ? 0 : ( preg_match( '/joint (media |press |ministerial )?statement|press statement|statement/i', $t ) ? 1 : 2 );
			$sum  = 0;
			if ( array_intersect( $cats, $leader ) ) {
				$sum = function_exists( 'apt_sum_number' ) ? apt_sum_number( $p->ID ) : apt_ovl_ordinal( $t );
			}
			$idx['posts'][ $p->ID ] = array( 't' => $t, 'n' => apt_ovl_norm( $t ), 'o' => apt_ovl_ordinal( $t ), 's' => $sum, 'r' => $rank, 'c' => $cats, 'd' => $p->post_date );
			if ( array_intersect( $cats, $kd ) ) {
				$idx['keydocs'][] = $p->ID;
			}
		}
	}
	set_transient( 'apt_ovl_index_v1', $idx, 12 * HOUR_IN_SECONDS );
	return $idx;
}
add_action( 'save_post_post', function () { delete_transient( 'apt_ovl_index_v1' ); } );
add_action( 'edited_category', function () { delete_transient( 'apt_ovl_index_v1' ); } );
add_action( 'created_category', function () { delete_transient( 'apt_ovl_index_v1' ); } );

/** The post for meeting $n of mechanism $m: array( post id|0, how ). */
function apt_ovl_find_meeting( $idx, $m, $n ) {
	if ( ! $m['cats'] ) {
		return array( 0, 'no category for this mechanism on the site' );
	}
	$hit = array();
	foreach ( $idx['posts'] as $id => $p ) {
		if ( ! array_intersect( $p['c'], $m['cats'] ) ) {
			continue;
		}
		if ( $m['informal'] ) {
			$ok = false !== stripos( $p['t'], 'informal' ) && $p['o'] === $n;
		} elseif ( 'leader' === $m['level'] ) {
			$ok = $p['s'] === $n && false === stripos( $p['t'], 'informal' );
		} else {
			$ok = $p['o'] === $n;
		}
		if ( $ok ) {
			$hit[ $id ] = $p;
		}
	}
	if ( ! $hit ) {
		return array( 0, 'no post for this meeting on the site' );
	}
	uasort( $hit, function ( $a, $b ) { return array( $a['r'], $a['d'] ) <=> array( $b['r'], $b['d'] ); } );
	$first = reset( $hit );
	return array( key( $hit ), 1 === count( $hit ) || $first['r'] < 2 ? 'sure' : 'check' );
}

/* --------------------------------------------------------- suggestions */

/** End (byte offset in $text) of the fewest words from $pos that read as alias $a. */
function apt_ovl_extent( $text, $pos, $a ) {
	$tail = substr( $text, $pos, 220 );
	preg_match_all( '/\S+/', $tail, $toks, PREG_OFFSET_CAPTURE );
	foreach ( array_slice( $toks[0], 0, 16 ) as $tok ) {
		$piece = rtrim( substr( $tail, 0, $tok[1] + strlen( $tok[0] ) ), '.,;:' );
		if ( 0 === strpos( apt_ovl_norm( $piece ), $a ) ) {
			// Keep a closing bracket only when the phrase opened one.
			if ( ')' === substr( $piece, -1 ) && substr_count( $piece, '(' ) < substr_count( $piece, ')' ) ) {
				$piece = substr( $piece, 0, -1 );
			}
			return $pos + strlen( $piece );
		}
	}
	return 0;
}

/** The longest mechanism alias at $pos: array( alias, entry ) or null. */
function apt_ovl_alias_at( $idx, $text, $pos ) {
	$rest = apt_ovl_norm( substr( $text, $pos, 160 ) );
	if ( '' === $rest ) {
		return null;
	}
	static $sorted = null;
	if ( null === $sorted ) {
		$sorted = array_keys( $idx['alias'] );
		usort( $sorted, function ( $a, $b ) { return strlen( $b ) - strlen( $a ); } );
	}
	foreach ( $sorted as $a ) {
		if ( 0 === strncmp( $rest, $a, strlen( $a ) ) && ( strlen( $rest ) === strlen( $a ) || ! ctype_alnum( $rest[ strlen( $a ) ] ) ) ) {
			return array( $a, $idx['alias'][ $a ] );
		}
	}
	return null;
}

/**
 * Suggested links for one paragraph's plain text. Each: s, e (byte offsets),
 * phrase, href, title, how (sure|check|outside|reason it has none), kind.
 */
function apt_ovl_suggest_text( $text, $idx ) {
	$out = array();
	$add = function ( $s, $e, $href, $title, $how, $kind ) use ( &$out, $text ) {
		if ( $e > $s ) {
			$out[] = array( 's' => $s, 'e' => $e, 'phrase' => substr( $text, $s, $e - $s ), 'href' => $href, 'title' => $title, 'how' => $how, 'kind' => $kind );
		}
	};
	$post_link = function ( $id ) use ( $idx ) {
		return $id ? array( get_permalink( $id ), $idx['posts'][ $id ]['t'] ) : array( '', '' );
	};

	// Meetings: "28th APT Summit", "Twenty-Third AEM+3 Consultations", and bare mechanism names.
	if ( $idx['alias'] ) {
		preg_match_all( '/(?<![\p{L}\p{N}+])(?=[\p{L}\p{N}])/u', $text, $starts, PREG_OFFSET_CAPTURE );
		$last = -1;
		foreach ( $starts[0] as $st ) {
			$p = $st[1];
			if ( $p < $last ) {
				continue;
			}
			if ( preg_match( '/\G(' . apt_ovl_ord_re() . ')\s+/iu', $text, $om, 0, $p ) ) {
				$after = $p + strlen( $om[0] );
				$hit   = apt_ovl_alias_at( $idx, $text, $after );
				if ( $hit ) {
					$end = apt_ovl_extent( $text, $after, $hit[0] );
					if ( $end ) {
						$m = $idx['mechs'][ $hit[1][0] ];
						list( $id, $how ) = apt_ovl_find_meeting( $idx, $m, apt_ovl_ordinal( $om[1] ) );
						list( $href, $title ) = $post_link( $id );
						$add( $p, $end, $href, $title, $how, $m['label'] );
						$last = $end;
						continue;
					}
				}
			}
			$hit = apt_ovl_alias_at( $idx, $text, $p );
			if ( $hit && $hit[1][1] ) {
				$m   = $idx['mechs'][ $hit[1][0] ];
				$end = apt_ovl_extent( $text, $p, $hit[0] );
				// "APT Senior Officials' Meeting on Drugs Matters": the name goes on, so
				// it is another body than the shorter name matched; leave it.
				if ( $end && preg_match( '/^\s+(on|for|of)\b/i', substr( $text, $end, 8 ) ) ) {
					continue;
				}
				// "APT Senior Officials Meeting (SOMHD+3)": the acronym after it names
				// another mechanism; the acronym gets the link instead.
				if ( $end && preg_match( '/^\s*\(([^)]{2,30})\)/', substr( $text, $end, 40 ), $am ) ) {
					$other = apt_ovl_alias_at( $idx, $am[1], 0 );
					if ( $other && $other[1][0] !== $hit[1][0] ) {
						continue;
					}
				}
				if ( $end && ( $m['href'] || $m['cat'] ) ) {
					$add( $p, $end, $m['href'] ? $m['href'] : get_category_link( $m['cat'] ), $m['href'] ? $m['href'] : $m['label'] . ' (all meetings)', 'sure', 'mechanism' );
					$last = $end;
				}
			}
		}
	}

	// Work Plans by their years.
	if ( preg_match_all( '/Work\s+Plan[^.;]{0,40}?\(?((?:19|20)\d\d)\s*[–—-]\s*((?:19|20)\d\d)\)?/u', $text, $wm, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
		foreach ( $wm as $w ) {
			$id = 0;
			foreach ( $idx['keydocs'] as $k ) {
				$t = $idx['posts'][ $k ]['t'];
				if ( false !== stripos( $t, 'work plan' ) && false !== strpos( $t, $w[1][0] ) && false !== strpos( $t, $w[2][0] ) ) {
					$id = $k;
					break;
				}
			}
			list( $href, $title ) = $post_link( $id );
			$add( $w[0][1], $w[0][1] + strlen( rtrim( $w[0][0], '(' ) ), $href, $title, $id ? 'sure' : 'no post for this Work Plan on the site', 'document' );
		}
	}

	// Key documents by their title ("Manila Declaration", "East Asia Vision Group Report").
	foreach ( $idx['keydocs'] as $k ) {
		$t    = $idx['posts'][ $k ]['t'];
		$core = trim( preg_split( '/,| – | — | - |\s\d{1,2} \w+ \d{4}/u', $t )[0] );
		$core = preg_replace( '/^\d+(?:st|nd|rd|th) APT Summit\s*[—–-]\s*/u', '', $core );
		$words = str_word_count( $core );
		if ( false !== stripos( $core, 'work plan' ) || ( $words < 3 && ! ( 2 === $words && preg_match( '/Declaration|Statement|Vision|Charter|Agreement|Plan/', $core ) ) ) ) {
			continue;
		}
		if ( preg_match( '/(?<![\p{L}\p{N}])' . preg_quote( $core, '/' ) . '(?![\p{L}\p{N}])/iu', $text, $dm, PREG_OFFSET_CAPTURE ) ) {
			list( $href, $title ) = $post_link( $k );
			$add( $dm[0][1], $dm[0][1] + strlen( $dm[0][0] ), $href, $title, 'sure', 'document' );
		}
	}

	// Titles in quotation marks that match a post.
	if ( preg_match_all( '/[“"]([^”"]{12,220})[”"]/u', $text, $qm, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
		foreach ( $qm as $q ) {
			$n = apt_ovl_norm( $q[1][0] );
			foreach ( $idx['posts'] as $id => $p ) {
				if ( $p['n'] === $n ) {
					list( $href, $title ) = $post_link( $id );
					$add( $q[1][1], $q[1][1] + strlen( $q[1][0] ), $href, $title, 'sure', 'document' );
					break;
				}
			}
		}
	}

	// Outside bodies.
	foreach ( apt_ovl_external() as $name => $url ) {
		$i = strpos( $text, $name );
		if ( false !== $i ) {
			$add( $i, $i + strlen( $name ), $url, $url, 'outside', 'outside body' );
		}
	}

	// No overlaps: earliest first, then longest.
	usort( $out, function ( $a, $b ) { return array( $a['s'], $b['e'] - $b['s'] ) <=> array( $b['s'], $a['e'] - $a['s'] ); } );
	$kept = array();
	$last = -1;
	foreach ( $out as $x ) {
		if ( $x['s'] >= $last ) {
			$kept[] = $x;
			$last   = $x['e'];
		}
	}
	return $kept;
}

/* ------------------------------------------------------- page content */

/**
 * The page's headings, paragraphs and list items as plain text, with a map from
 * each byte of the text back to the raw content.
 */
function apt_ovl_blocks( $content ) {
	$blocks = array();
	preg_match_all( '#<(p|li|h[2-4])\b[^>]*>(.*?)</\1>#is', $content, $mm, PREG_SET_ORDER | PREG_OFFSET_CAPTURE );
	foreach ( $mm as $m ) {
		$base  = $m[2][1];
		$inner = $m[2][0];
		$b     = array( 'tag' => strtolower( $m[1][0] ), 'raw' => $inner, 'base' => $base, 'text' => '', 'rs' => array(), 're' => array(), 'seg' => array(), 'ina' => array(), 'supend' => array(), 'links' => array() );
		$parts = preg_split( '/(<[^>]*>)/', $inner, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_OFFSET_CAPTURE );
		$seg   = 0;
		$depth = 0;
		$insup = array(); // bytes inside the <sup> being read ("28<sup>th</sup>")
		$in_sup = false;
		foreach ( $parts as $part ) {
			list( $tok, $off ) = $part;
			if ( '' === $tok ) {
				continue;
			}
			// A raised or lowered ordinal is part of the words around it: a link may
			// cover "28<sup>th</sup> APT Summit". One that would end inside the
			// <sup> ends after its closing tag instead (supend).
			if ( preg_match( '#^<(/?)su[pb]\b#i', $tok, $sm ) ) {
				$in_sup = '' === $sm[1];
				if ( '/' === $sm[1] ) {
					foreach ( $insup as $k ) {
						$b['supend'][ $k ] = $base + $off + strlen( $tok );
					}
					$insup = array();
				}
				continue;
			}
			if ( '<' === $tok[0] ) {
				$seg++;
				if ( preg_match( '#^<a\b#i', $tok ) ) {
					$depth++;
				} elseif ( preg_match( '#^</a\s*>#i', $tok ) ) {
					$depth = max( 0, $depth - 1 );
				}
				continue;
			}
			// Text: entities decoded; a non-breaking space read as a space.
			foreach ( preg_split( '/(&#?\w+;|\xC2\xA0)/', $tok, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_OFFSET_CAPTURE ) as $piece ) {
				list( $s, $o ) = $piece;
				if ( '' === $s ) {
					continue;
				}
				$raw = $base + $off + $o;
				if ( '&' === $s[0] || "\xC2\xA0" === $s ) {
					$dec = "\xC2\xA0" === $s ? ' ' : str_replace( "\xC2\xA0", ' ', html_entity_decode( $s, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
					for ( $k = 0, $n = strlen( $dec ); $k < $n; $k++ ) {
						if ( $in_sup ) {
							$insup[] = count( $b['rs'] );
						}
						$b['rs'][] = $raw;
						$b['re'][] = $raw + strlen( $s );
						$b['seg'][] = $seg;
						$b['ina'][] = $depth;
					}
					$b['text'] .= $dec;
				} else {
					for ( $k = 0, $n = strlen( $s ); $k < $n; $k++ ) {
						if ( $in_sup ) {
							$insup[] = count( $b['rs'] );
						}
						$b['rs'][] = $raw + $k;
						$b['re'][] = $raw + $k + 1;
						$b['seg'][] = $seg;
						$b['ina'][] = $depth;
					}
					$b['text'] .= $s;
				}
			}
		}
		if ( preg_match_all( '#<a\s[^>]*href=(["\'])(.*?)\1[^>]*>(.*?)</a>#is', $inner, $lm, PREG_SET_ORDER ) ) {
			foreach ( $lm as $l ) {
				$b['links'][] = array( 'href' => html_entity_decode( $l[2], ENT_QUOTES, 'UTF-8' ), 'text' => trim( html_entity_decode( wp_strip_all_tags( $l[3] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
			}
		}
		$blocks[] = $b;
	}
	return $blocks;
}

/** Same address, ignoring the scheme, "www." and a trailing slash. */
function apt_ovl_url_key( $u ) {
	return untrailingslashit( preg_replace( '#^https?://(www\.)?#i', '', strtolower( trim( $u ) ) ) );
}

/**
 * All suggestions for the page, per block, with a key each and where to insert
 * the link in the raw content. $first: one link per address in each section.
 */
function apt_ovl_suggest_page( $content, $first = true ) {
	$idx      = apt_ovl_index();
	$sections = array( 'Political-Security', 'Economic and Finance', 'Socio-Cultural', 'Track 1.5' );
	$section  = '';
	$seen     = array();
	$out      = array();
	foreach ( apt_ovl_blocks( $content ) as $bi => $b ) {
		$entry = array( 'tag' => $b['tag'], 'text' => $b['text'], 'sug' => array() );
		if ( 'h' === $b['tag'][0] ) {
			foreach ( $sections as $s ) {
				if ( false !== stripos( $b['text'], $s ) ) {
					$section = $s;
				}
			}
			$out[] = $entry;
			continue;
		}
		foreach ( $b['links'] as $l ) {
			$seen[ $section ][ apt_ovl_url_key( $l['href'] ) ] = true;
		}
		if ( '' === trim( $b['text'] ) || preg_match( '/\[[a-z_-]+[\s\]]/i', $b['raw'] ) ) {
			$out[] = $entry; // empty, or holds a shortcode
			continue;
		}
		foreach ( apt_ovl_suggest_text( $b['text'], $idx ) as $sg ) {
			$s = $sg['s'];
			$e = $sg['e'] - 1;
			// Not inside a link, not across tags.
			$ok = true;
			for ( $k = $s; $k <= $e; $k++ ) {
				if ( $b['ina'][ $k ] || $b['seg'][ $k ] !== $b['seg'][ $s ] ) {
					$ok = false;
					break;
				}
			}
			if ( ! $ok ) {
				continue;
			}
			$sg['rs'] = $b['rs'][ $s ];
			$sg['re'] = isset( $b['supend'][ $e ] ) ? $b['supend'][ $e ] : $b['re'][ $e ]; // past a closing </sup>
			if ( $sg['href'] ) {
				$key = apt_ovl_url_key( $sg['href'] );
				if ( $first && isset( $seen[ $section ][ $key ] ) ) {
					continue; // linked earlier in this section
				}
				$seen[ $section ][ $key ] = true;
			}
			$sg['key'] = substr( md5( $sg['rs'] . '|' . $sg['re'] . '|' . $sg['href'] ), 0, 12 );
			$entry['sug'][] = $sg;
		}
		$out[] = $entry;
	}
	return $out;
}

/** $content with links added for the suggestions whose keys are in $keys. */
function apt_ovl_apply( $content, $keys ) {
	$ins = array();
	foreach ( apt_ovl_suggest_page( $content, ! empty( $_POST['apt_ovl_first'] ) ) as $b ) { // phpcs:ignore WordPress.Security.NonceVerification -- checked by the caller
		foreach ( $b['sug'] as $sg ) {
			if ( $sg['href'] && in_array( $sg['key'], $keys, true ) ) {
				$ins[] = $sg;
			}
		}
	}
	usort( $ins, function ( $a, $b ) { return $b['rs'] - $a['rs']; } );
	foreach ( $ins as $sg ) {
		$content = substr( $content, 0, $sg['re'] ) . '</a>' . substr( $content, $sg['re'] );
		$content = substr( $content, 0, $sg['rs'] ) . '<a href="' . esc_url( $sg['href'] ) . '">' . substr( $content, $sg['rs'] );
	}
	return array( $content, count( $ins ) );
}

/* ----------------------------------------------------------- link check */

/** Where an address on this site goes: array( found, title ). Outside addresses: null. */
function apt_ovl_resolve( $href ) {
	$home = wp_parse_url( home_url() );
	$u    = wp_parse_url( $href );
	if ( ! $u || ( isset( $u['host'] ) && preg_replace( '/^www\./', '', strtolower( $u['host'] ) ) !== preg_replace( '/^www\./', '', strtolower( $home['host'] ) ) ) ) {
		return null;
	}
	if ( empty( $u['path'] ) || '/' === $u['path'] || ! empty( $u['fragment'] ) && empty( $u['path'] ) ) {
		return array( true, '' );
	}
	$path = $u['path'];
	if ( false !== strpos( $path, '/wp-content/uploads/' ) ) {
		$up   = wp_upload_dir( null, false );
		$file = $up['basedir'] . substr( $path, strpos( $path, '/wp-content/uploads/' ) + strlen( '/wp-content/uploads' ) );
		return array( is_file( urldecode( $file ) ), wp_basename( $path ) );
	}
	$id = url_to_postid( home_url( $path ) );
	if ( $id ) {
		return array( 'publish' === get_post_status( $id ), html_entity_decode( wp_strip_all_tags( get_the_title( $id ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	}
	$rel = trim( $path, '/' );
	if ( preg_match( '#^(?:category/)?(.+)$#', $rel, $cm ) && 0 === strpos( $rel, 'category/' ) ) {
		$c = get_category_by_path( $cm[1], false );
		return array( (bool) $c, $c ? $c->name : '' );
	}
	$page = get_page_by_path( $rel );
	if ( $page ) {
		return array( 'publish' === $page->post_status, $page->post_title );
	}
	if ( function_exists( 'apt_mech_external' ) ) {
		foreach ( apt_mech_external() as $e ) {
			if ( in_array( '/' . $rel . '/', $e[1], true ) ) {
				return array( true, '' ); // redirected to the body's own site
			}
		}
	}
	return array( false, '' );
}

/** The page's links whose number or years differ from where they go, or that go nowhere. */
function apt_ovl_check( $content ) {
	$issues = array();
	foreach ( apt_ovl_blocks( $content ) as $b ) {
		foreach ( $b['links'] as $l ) {
			$r = apt_ovl_resolve( $l['href'] );
			if ( null === $r ) {
				continue;
			}
			list( $found, $title ) = $r;
			if ( ! $found ) {
				$issues[] = array( $l, 'goes to a page that isn’t on the site' );
				continue;
			}
			$target = $title . ' ' . str_replace( '-', ' ', $l['href'] );
			$yt     = apt_ovl_years( $l['text'] );
			$yh     = apt_ovl_years( $title ? $title : $l['href'] );
			$ot     = apt_ovl_ordinal( $l['text'] );
			$oh     = apt_ovl_ordinal( $title ? $title : str_replace( '-', ' ', $l['href'] ) );
			if ( $yt && $yh && ! array_intersect( $yt, $yh ) ) {
				$issues[] = array( $l, sprintf( 'years differ: the text says %s, the link goes to %s', implode( '–', $yt ), $title ? '“' . $title . '”' : implode( '–', $yh ) ) );
			} elseif ( $ot && $oh && $ot !== $oh ) {
				$issues[] = array( $l, sprintf( 'number differs: the text says %d, the link goes to %s', $ot, $title ? '“' . $title . '”' : $oh ) );
			}
			unset( $target );
		}
	}
	return $issues;
}

/* ---------------------------------------------------------- new edition */

/** Paragraphs of a PDF, with PDF quirks smoothed (ligatures, contents page lines). */
function apt_ovl_pdf_paragraphs( $file ) {
	if ( ! function_exists( 'apt_alf_pdf_pages' ) ) {
		return array();
	}
	$pages = apt_alf_pdf_pages( $file );
	if ( ! $pages || ! trim( implode( '', $pages ) ) ) {
		$pages = apt_alf_pdf_pages( $file, true ); // pdftotext, where the server has it
	}
	$out = array();
	foreach ( apt_alf_pdf_paragraphs( $pages ) as $p ) {
		$t = str_replace( array( 'ﬁ', 'ﬂ', 'ﬀ', 'ﬃ', 'ﬄ', "\xC2\xAD" ), array( 'fi', 'fl', 'ff', 'ffi', 'ffl', '' ), is_array( $p ) ? $p[1] : $p );
		$t = trim( preg_replace( '/\s+/u', ' ', $t ) );
		$t = preg_replace( '/^\d{1,2}\.\s+/', '', $t ); // paragraph number
		if ( ! $out ) {
			$t = trim( preg_replace( '/^Overview of ASEAN Plus Three Cooperation\b/i', '', $t ) ); // title on the first page
		}
		if ( '' === $t || preg_match( '/\.{4,}|…{2,}/u', $t ) ) {
			continue; // contents page
		}
		// A sentence split where a line starts with a date ("held on" / "24 September") or ends in a number whose raised "th" was lost ("The 19" / "APT Summit").
		$last = count( $out ) - 1;
		if ( $last >= 0 && ! preg_match( '/[.!?:;"”’)]$/u', $out[ $last ] ) && ( preg_match( '/^[\p{Ll}\d]/u', $t ) || preg_match( '/\b\d{1,2}$/', $out[ $last ] ) ) ) {
			$out[ $last ] .= ' ' . $t;
			continue;
		}
		$out[] = $t;
	}
	return $out;
}

/** The page's own paragraphs for comparing: not shortcodes, not cards (text that is all one link). */
function apt_ovl_page_paragraphs( $content ) {
	$out = array();
	foreach ( apt_ovl_blocks( $content ) as $b ) {
		$own = '';
		// Byte by byte (str_split() gives one empty piece for an empty string on older PHP).
		for ( $k = 0, $n = strlen( $b['text'] ); $k < $n; $k++ ) {
			$own .= empty( $b['ina'][ $k ] ) ? $b['text'][ $k ] : '';
		}
		if ( '' !== trim( $own ) && ! preg_match( '/^\s*\[/', $b['text'] ) ) {
			$out[] = trim( preg_replace( '/\s+/u', ' ', $b['text'] ) );
		}
	}
	return $out;
}

/** Text for comparing: case, quotes, dashes, spacing and footnote numbers ignored. */
function apt_ovl_cmp_key( $s ) {
	$s = str_replace( array( '’', '‘', '“', '”', '–', '—' ), array( "'", "'", '"', '"', '-', '-' ), $s );
	$s = preg_replace( '/(?<=[a-z\)\.,;])\d{1,2}(?=[\s.,;:]|$)/u', '', $s ); // footnote mark: "Summit,3"
	$s = preg_replace( '/\b(\d{1,2})\s*(?:st|nd|rd|th)\b/i', '$1', $s ); // PDFs often lose the raised "th"
	return trim( preg_replace( '/[^a-z0-9]+/', ' ', strtolower( remove_accents( $s ) ) ) );
}

/** Sentences of paragraphs: array( array( paragraph index, sentence ) ). */
function apt_ovl_sentences( $paras ) {
	$out = array();
	foreach ( array_values( $paras ) as $i => $p ) {
		foreach ( preg_split( '/(?<=[.!?;])["”’)]?\s+(?=[A-Z“"(\d])/u', $p ) as $s ) {
			if ( '' !== apt_ovl_cmp_key( $s ) ) {
				$out[] = array( $i, trim( $s ) );
			}
		}
	}
	return $out;
}

/**
 * What changed between the page ($old paragraphs) and the new PDF ($new),
 * sentence by sentence, as PDF paragraph breaks can't be trusted. Each item:
 * array( changed|new|removed, page text, new text, where on the page ).
 */
function apt_ovl_diff( $old, $new ) {
	$os = apt_ovl_sentences( $old );
	$ns = apt_ovl_sentences( $new );
	$a  = array_map( function ( $x ) { return apt_ovl_cmp_key( $x[1] ); }, $os );
	$b  = array_map( function ( $x ) { return apt_ovl_cmp_key( $x[1] ); }, $ns );
	$n  = min( count( $a ), 1500 );
	$m  = min( count( $b ), 1500 );
	$l  = array_fill( 0, $n + 1, array_fill( 0, $m + 1, 0 ) );
	for ( $i = $n - 1; $i >= 0; $i-- ) {
		for ( $j = $m - 1; $j >= 0; $j-- ) {
			$l[ $i ][ $j ] = $a[ $i ] === $b[ $j ] ? $l[ $i + 1 ][ $j + 1 ] + 1 : max( $l[ $i + 1 ][ $j ], $l[ $i ][ $j + 1 ] );
		}
	}
	$where = function ( $pi ) use ( $old ) {
		$old = array_values( $old );
		return isset( $old[ $pi ] ) ? mb_strimwidth( $old[ $pi ], 0, 90, '…' ) : '';
	};
	$out   = array();
	$gone  = array();
	$came  = array();
	$at    = 0; // the page paragraph we're in
	$skip  = 0; // cover and title lines before the first shared sentence
	$begun = false;
	$flush = function () use ( &$out, &$gone, &$came, &$at, &$skip, &$begun, $os, $ns, $where ) {
		if ( ! $begun ) {
			$skip += count( $came );
			$came  = array();
		}
		foreach ( $gone as $gi => $g ) {
			$best = -1;
			$bp   = 0;
			foreach ( $came as $ci => $c ) {
				similar_text( mb_substr( apt_ovl_cmp_key( $os[ $g ][1] ), 0, 400 ), mb_substr( apt_ovl_cmp_key( $ns[ $c ][1] ), 0, 400 ), $pct );
				if ( $pct > $bp ) {
					$bp   = $pct;
					$best = $ci;
				}
			}
			if ( $best >= 0 && $bp >= 60 ) {
				$out[] = array( 'changed', $os[ $g ][1], $ns[ $came[ $best ] ][1], $where( $os[ $g ][0] ) );
				unset( $came[ $best ], $gone[ $gi ] );
			}
		}
		foreach ( $gone as $g ) {
			$out[] = array( 'removed', $os[ $g ][1], '', $where( $os[ $g ][0] ) );
		}
		foreach ( $came as $c ) {
			$out[] = array( 'new', '', $ns[ $c ][1], $where( $at ) );
		}
		$gone = array();
		$came = array();
	};
	$i = 0;
	$j = 0;
	while ( $i < $n || $j < $m ) {
		if ( $i < $n && $j < $m && $a[ $i ] === $b[ $j ] ) {
			$flush();
			$begun = true;
			$at    = $os[ $i ][0];
			$i++;
			$j++;
		} elseif ( $j < $m && ( $i >= $n || $l[ $i ][ $j + 1 ] >= $l[ $i + 1 ][ $j ] ) ) {
			$came[] = $j++;
		} else {
			$gone[] = $i++;
		}
	}
	$flush();
	return array( 'items' => $out, 'same' => $l[0][0], 'skipped' => $skip, 'total' => $m );
}

/** Two sentences as HTML with the words that differ marked: array( old, new ). */
function apt_ovl_word_diff( $old, $new ) {
	$a = preg_split( '/\s+/u', trim( $old ) );
	$b = preg_split( '/\s+/u', trim( $new ) );
	$k = function ( $w ) {
		return apt_ovl_cmp_key( $w );
	};
	$ka = array_map( $k, $a );
	$kb = array_map( $k, $b );
	$n  = count( $a );
	$m  = count( $b );
	$l  = array_fill( 0, $n + 1, array_fill( 0, $m + 1, 0 ) );
	for ( $i = $n - 1; $i >= 0; $i-- ) {
		for ( $j = $m - 1; $j >= 0; $j-- ) {
			$l[ $i ][ $j ] = $ka[ $i ] === $kb[ $j ] ? $l[ $i + 1 ][ $j + 1 ] + 1 : max( $l[ $i + 1 ][ $j ], $l[ $i ][ $j + 1 ] );
		}
	}
	$x = array();
	$y = array();
	$i = 0;
	$j = 0;
	while ( $i < $n || $j < $m ) {
		if ( $i < $n && $j < $m && $ka[ $i ] === $kb[ $j ] ) {
			$x[] = esc_html( $a[ $i++ ] );
			$y[] = esc_html( $b[ $j++ ] );
		} elseif ( $j < $m && ( $i >= $n || $l[ $i ][ $j + 1 ] >= $l[ $i + 1 ][ $j ] ) ) {
			$y[] = '<ins>' . esc_html( $b[ $j++ ] ) . '</ins>';
		} else {
			$x[] = '<del>' . esc_html( $a[ $i++ ] ) . '</del>';
		}
	}
	return array( implode( ' ', $x ), implode( ' ', $y ) );
}

/* ------------------------------------------------- update the page text */

/** The four sections, by words in their headings. */
function apt_ovl_sections() {
	return array(
		'ps' => 'Political-Security',
		'ec' => 'Economic and Finance',
		'sc' => 'Socio-Cultural',
		'tr' => 'Track 1.5',
	);
}

/** Which section a heading's text starts, or ''. */
function apt_ovl_section_of( $text ) {
	foreach ( apt_ovl_sections() as $k => $words ) {
		if ( false !== stripos( $text, $words ) ) {
			return $k;
		}
	}
	return '';
}

/**
 * The Overview's text from a Word file: array( 'in' => paragraphs before the
 * first section, 'ps' => …, 'ec' => …, 'sc' => …, 'tr' => … ), each paragraph
 * as HTML with its italics (<em>), raised ordinals (<sup>) and links (<a>).
 * Stops at a heading "Notes". Typed paragraph numbers ("2. ") are left out.
 */
function apt_ovl_docx_text( $file ) {
	if ( ! class_exists( 'ZipArchive' ) || ! class_exists( 'DOMDocument' ) ) {
		return new WP_Error( 'apt_ovl', 'The server can’t read Word files (ZipArchive or DOM missing).' );
	}
	$zip = new ZipArchive();
	if ( true !== $zip->open( $file ) ) {
		return new WP_Error( 'apt_ovl', 'That isn’t a Word (.docx) file.' );
	}
	$xml  = (string) $zip->getFromName( 'word/document.xml' );
	$rels = (string) $zip->getFromName( 'word/_rels/document.xml.rels' );
	$zip->close();
	if ( '' === $xml ) {
		return new WP_Error( 'apt_ovl', 'That isn’t a Word (.docx) file.' );
	}
	$targets = array();
	if ( preg_match_all( '/<Relationship\b[^>]*>/', $rels, $rm ) ) {
		foreach ( $rm[0] as $r ) {
			if ( preg_match( '/\bId="([^"]+)"/', $r, $id ) && preg_match( '/\bTarget="([^"]+)"/', $r, $tg ) ) {
				$targets[ $id[1] ] = html_entity_decode( $tg[1], ENT_QUOTES | ENT_XML1, 'UTF-8' );
			}
		}
	}
	$dom = new DOMDocument();
	$old = libxml_use_internal_errors( true );
	$dom->loadXML( $xml, LIBXML_NONET );
	libxml_use_internal_errors( $old );
	$xp = new DOMXPath( $dom );
	$xp->registerNamespace( 'w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main' );
	$xp->registerNamespace( 'r', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships' );

	$out = array( 'in' => array(), 'ps' => array(), 'ec' => array(), 'sc' => array(), 'tr' => array() );
	$cur = 'in';
	foreach ( $xp->query( '//w:body/w:p' ) as $p ) {
		$plain = '';
		foreach ( $xp->query( './/w:t', $p ) as $t ) {
			$plain .= $t->textContent;
		}
		$plain = trim( $plain );
		if ( '' === $plain ) {
			continue;
		}
		$style     = $xp->evaluate( 'string(w:pPr/w:pStyle/@w:val)', $p );
		$is_head   = (bool) preg_match( '/^(Heading|Title)/i', $style ) || ( mb_strlen( $plain ) < 60 && ! preg_match( '/[.;:]$/', $plain ) && '' !== apt_ovl_section_of( $plain ) );
		if ( $is_head ) {
			if ( preg_match( '/^Notes\b/i', $plain ) ) {
				break;
			}
			$k = apt_ovl_section_of( $plain );
			if ( $k ) {
				$cur = $k;
			}
			continue; // other headings (the document's title) are not page text
		}
		// Runs, with their link, italics and raised position; same formatting joined.
		$parts = array();
		foreach ( $xp->query( './w:r | ./w:hyperlink/w:r | ./w:ins/w:r | ./w:smartTag/w:r', $p ) as $r ) {
			$text = '';
			foreach ( $r->childNodes as $c ) {
				if ( 'w:t' === $c->nodeName ) {
					$text .= $c->textContent;
				} elseif ( 'w:tab' === $c->nodeName || 'w:br' === $c->nodeName ) {
					$text .= ' ';
				}
			}
			if ( '' === $text ) {
				continue;
			}
			$link = '';
			if ( 'w:hyperlink' === $r->parentNode->nodeName ) {
				$rid  = $r->parentNode->getAttributeNS( 'http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'id' );
				$link = isset( $targets[ $rid ] ) ? $targets[ $rid ] : '';
			}
			$italic = $xp->query( './w:rPr/w:i[not(@w:val="0") and not(@w:val="false")]', $r )->length > 0;
			$sup    = 'superscript' === $xp->evaluate( 'string(./w:rPr/w:vertAlign/@w:val)', $r );
			$key    = $link . '|' . (int) $italic . '|' . (int) $sup;
			if ( $parts && end( $parts )[0] === $key ) {
				$parts[ count( $parts ) - 1 ][1] .= $text;
			} else {
				$parts[] = array( $key, $text, $link, $italic, $sup );
			}
		}
		$html = '';
		$open = '';
		foreach ( $parts as $i => $x ) {
			list( , $text, $link, $italic, $sup ) = $x;
			if ( 0 === $i ) {
				$text = preg_replace( '/^\s*\d{1,2}\.\s+/', '', $text ); // typed paragraph number
			}
			$h = esc_html( $text );
			if ( $sup ) {
				$h = '<sup>' . $h . '</sup>';
			}
			if ( $italic ) {
				$h = '<em>' . $h . '</em>';
			}
			if ( $link !== $open ) { // links can span several runs
				if ( $open ) {
					$html .= '</a>';
				}
				if ( $link ) {
					$html .= '<a href="' . esc_url( $link ) . '">';
				}
				$open = $link;
			}
			$html .= $h;
		}
		if ( $open ) {
			$html .= '</a>';
		}
		$html = trim( str_replace( '</em><em>', '', $html ) );
		if ( '' !== $html ) {
			$out[ $cur ][] = $html;
		}
	}
	foreach ( apt_ovl_sections() as $k => $words ) {
		if ( ! $out[ $k ] ) {
			return new WP_Error( 'apt_ovl', sprintf( 'The Word file has no “%s” section. Keep the four section headings as they are.', $words ) );
		}
	}
	return $out;
}

/**
 * The page's text paragraphs per section, with where each sits in the raw
 * content: [ start, end, inner start, inner end, opening tag, wrapped ]. Not
 * paragraphs that hold a shortcode, only an image, or only links (cards).
 * Block-editor paragraphs count with their <!-- wp:paragraph --> markers.
 */
function apt_ovl_text_slots( $content ) {
	$heads = array();
	if ( preg_match_all( '#<h[1-6]\b[^>]*>(.*?)</h[1-6]>#is', $content, $hm, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
		foreach ( $hm as $h ) {
			$k = apt_ovl_section_of( wp_strip_all_tags( $h[1][0] ) );
			if ( $k && ! isset( $heads[ $k ] ) ) {
				$heads[ $k ] = $h[0][1];
			}
		}
	}
	$slots = array( 'in' => array(), 'ps' => array(), 'ec' => array(), 'sc' => array(), 'tr' => array() );
	preg_match_all( '#<p\b[^>]*>(.*?)</p>#is', $content, $pm, PREG_SET_ORDER | PREG_OFFSET_CAPTURE );
	foreach ( $pm as $m ) {
		$inner = $m[1][0];
		$own   = trim( html_entity_decode( wp_strip_all_tags( preg_replace( '#<a\b.*?</a>#is', '', $inner ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ), " \t\n\r\0\x0B\xC2\xA0" );
		if ( '' === $own || preg_match( '/\[[a-z_]+/i', $inner ) ) {
			continue;
		}
		$start = $m[0][1];
		$end   = $start + strlen( $m[0][0] );
		$sec   = 'in';
		foreach ( $heads as $k => $pos ) {
			if ( $start > $pos ) {
				$sec = $k;
			}
		}
		$wrapped = false;
		if ( preg_match( '/<!--\s*wp:paragraph\b[^>]*-->\s*$/', substr( $content, max( 0, $start - 200 ), min( 200, $start ) ), $wb )
			&& preg_match( '/^\s*<!--\s*\/wp:paragraph\s*-->/', substr( $content, $end, 60 ), $we ) ) {
			$start  -= strlen( $wb[0] );
			$end    += strlen( $we[0] );
			$wrapped = true;
		}
		preg_match( '#^<p\b[^>]*>#i', $m[0][0], $ot );
		$slots[ $sec ][] = array( $start, $end, $m[1][1], $m[1][1] + strlen( $inner ), $ot[0], $wrapped );
	}
	return array( 'heads' => $heads, 'slots' => $slots );
}

/**
 * $content with each section's text paragraphs replaced by $new (from
 * apt_ovl_docx_text): paragraph by paragraph in place, so each keeps its spot
 * and settings (beside the cards, in its column); extra new ones follow the
 * last old one; old ones left over go. Nothing else changes.
 */
function apt_ovl_replace_text( $content, $new ) {
	$map = apt_ovl_text_slots( $content );
	foreach ( apt_ovl_sections() as $k => $words ) {
		if ( ! isset( $map['heads'][ $k ] ) ) {
			return new WP_Error( 'apt_ovl', sprintf( 'The page has no “%s” heading, so its text can’t be placed. Nothing was changed.', $words ) );
		}
	}
	$edits = array(); // [ start, end, replacement ]
	foreach ( $new as $sec => $paras ) {
		$old = $map['slots'][ $sec ];
		if ( ! $old ) {
			return new WP_Error( 'apt_ovl', 'A section of the page has no text paragraph to replace. Nothing was changed.' );
		}
		foreach ( $old as $i => $o ) {
			if ( isset( $paras[ $i ] ) ) {
				$edits[] = array( $o[2], $o[3], $paras[ $i ] ); // inner text only: the <p> keeps its settings
			} else {
				$edits[] = array( $o[0], $o[1], '' );
			}
		}
		if ( count( $paras ) > count( $old ) ) {
			$last  = end( $old );
			$extra = '';
			foreach ( array_slice( $paras, count( $old ) ) as $p ) {
				$extra .= $last[5] ? "\n\n<!-- wp:paragraph -->\n<p>" . $p . "</p>\n<!-- /wp:paragraph -->" : "\n<p>" . $p . '</p>';
			}
			$edits[] = array( $last[1], $last[1], $extra );
		}
	}
	usort( $edits, function ( $a, $b ) { return $b[0] - $a[0]; } );
	foreach ( $edits as $e ) {
		$content = substr( $content, 0, $e[0] ) . $e[2] . substr( $content, $e[1] );
	}
	return $content;
}

/** Saving the page as it is (its layout HTML included) needs the right to save any HTML. */
function apt_ovl_can_save_html() {
	return current_user_can( 'unfiltered_html' );
}

/** The page's "Download … PDF" link address, or ''. */
function apt_ovl_download_link( $content ) {
	if ( preg_match_all( '#<a\s[^>]*href=(["\'])([^"\']+\.pdf)\1[^>]*>(.*?)</a>#is', $content, $mm, PREG_SET_ORDER ) ) {
		foreach ( $mm as $m ) {
			if ( false !== stripos( wp_strip_all_tags( $m[3] ), 'download' ) ) {
				return $m[2];
			}
		}
	}
	return '';
}

/* --------------------------------------------------------------- screen */

add_action( 'admin_menu', function () {
	add_pages_page( __( 'Overview links', 'akseki-vi' ), __( 'Overview links', 'akseki-vi' ), 'edit_pages', 'apt-overview-links', 'apt_ovl_screen' );
} );

function apt_ovl_url( $args = array() ) {
	return add_query_arg( $args, admin_url( 'edit.php?post_type=page&page=apt-overview-links' ) );
}

add_action( 'admin_init', function () {
	if ( empty( $_POST['apt_ovl_do'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- checked next
		return;
	}
	check_admin_referer( 'apt_ovl' );
	$page = apt_ovl_page();
	if ( ! $page || ! current_user_can( 'edit_post', $page->ID ) ) {
		wp_die( esc_html__( 'You can’t edit the Overview page.', 'akseki-vi' ) );
	}
	$do = sanitize_key( wp_unslash( $_POST['apt_ovl_do'] ) );
	if ( in_array( $do, array( 'apply', 'pdf', 'textapply' ), true ) && ! apt_ovl_can_save_html() ) {
		wp_die( esc_html__( 'Only an administrator can save the Overview page from here: it holds layout HTML that would otherwise be stripped.', 'akseki-vi' ) );
	}

	if ( 'apply' === $do ) {
		if ( sanitize_text_field( wp_unslash( isset( $_POST['apt_ovl_hash'] ) ? $_POST['apt_ovl_hash'] : '' ) ) !== md5( $page->post_content ) ) {
			wp_safe_redirect( apt_ovl_url( array( 'msg' => 'stale' ) ) );
			exit;
		}
		$keys = array_map( 'sanitize_key', (array) wp_unslash( isset( $_POST['apt_ovl_keys'] ) ? $_POST['apt_ovl_keys'] : array() ) );
		list( $content, $n ) = apt_ovl_apply( $page->post_content, $keys );
		if ( $n ) {
			$r = wp_update_post( wp_slash( array( 'ID' => $page->ID, 'post_content' => $content ) ), true );
			if ( is_wp_error( $r ) ) {
				$n = -1;
			}
		}
		wp_safe_redirect( apt_ovl_url( array( 'msg' => 'applied', 'n' => $n ) ) );
		exit;
	}

	if ( 'compare' === $do && ! empty( $_FILES['apt_ovl_file']['tmp_name'] ) ) {
		$name = sanitize_file_name( wp_unslash( $_FILES['apt_ovl_file']['name'] ) );
		$ext  = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
		$tmp  = $_FILES['apt_ovl_file']['tmp_name']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- a temporary path from PHP
		$paras = 'pdf' === $ext ? apt_ovl_pdf_paragraphs( $tmp ) : array();
		$att   = 0;
		if ( $paras ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';
			$att = media_handle_upload( 'apt_ovl_file', 0 ); // kept: it can become the Download PDF
			$att = is_wp_error( $att ) ? 0 : (int) $att;
		}
		if ( ! $paras ) {
			wp_safe_redirect( apt_ovl_url( array( 'msg' => 'unread' ) ) );
			exit;
		}
		$old = apt_ovl_page_paragraphs( $page->post_content );
		$d = apt_ovl_diff( $old, array_map( 'trim', $paras ) );
		set_transient( 'apt_ovl_new_' . get_current_user_id(), array( 'name' => $name, 'att' => $att, 'count' => count( $paras ), 'diff' => $d ), DAY_IN_SECONDS );
		wp_safe_redirect( apt_ovl_url( array( 'msg' => 'compared' ) ) . '#apt-ovl-new' );
		exit;
	}

	if ( 'textdoc' === $do && ! empty( $_FILES['apt_ovl_doc']['tmp_name'] ) ) {
		$name = sanitize_file_name( wp_unslash( $_FILES['apt_ovl_doc']['name'] ) );
		$text = 'docx' === strtolower( pathinfo( $name, PATHINFO_EXTENSION ) ) ? apt_ovl_docx_text( $_FILES['apt_ovl_doc']['tmp_name'] ) : new WP_Error( 'apt_ovl', 'Upload a Word (.docx) file.' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- a temporary path from PHP
		if ( is_wp_error( $text ) ) {
			set_transient( 'apt_ovl_err_' . get_current_user_id(), $text->get_error_message(), HOUR_IN_SECONDS );
			wp_safe_redirect( apt_ovl_url( array( 'msg' => 'texterr' ) ) . '#apt-ovl-text' );
			exit;
		}
		set_transient( 'apt_ovl_text_' . get_current_user_id(), array( 'name' => $name, 'text' => $text ), DAY_IN_SECONDS );
		wp_safe_redirect( apt_ovl_url( array( 'msg' => 'textread' ) ) . '#apt-ovl-text' );
		exit;
	}

	if ( 'textapply' === $do ) {
		$doc = get_transient( 'apt_ovl_text_' . get_current_user_id() );
		if ( ! $doc || sanitize_text_field( wp_unslash( isset( $_POST['apt_ovl_hash'] ) ? $_POST['apt_ovl_hash'] : '' ) ) !== md5( $page->post_content ) ) {
			wp_safe_redirect( apt_ovl_url( array( 'msg' => 'stale' ) ) . '#apt-ovl-text' );
			exit;
		}
		$content = apt_ovl_can_save_html() ? apt_ovl_replace_text( $page->post_content, $doc['text'] ) : new WP_Error( 'apt_ovl', 'Only an administrator can replace the page text (the page has layout HTML only they may save).' );
		if ( ! is_wp_error( $content ) ) {
			$r = wp_update_post( wp_slash( array( 'ID' => $page->ID, 'post_content' => $content ) ), true );
			$content = is_wp_error( $r ) ? $r : $content;
		}
		if ( is_wp_error( $content ) ) {
			set_transient( 'apt_ovl_err_' . get_current_user_id(), $content->get_error_message(), HOUR_IN_SECONDS );
			wp_safe_redirect( apt_ovl_url( array( 'msg' => 'texterr' ) ) . '#apt-ovl-text' );
			exit;
		}
		delete_transient( 'apt_ovl_text_' . get_current_user_id() );
		wp_safe_redirect( apt_ovl_url( array( 'msg' => 'textdone' ) ) );
		exit;
	}

	if ( 'pdf' === $do ) {
		$new = get_transient( 'apt_ovl_new_' . get_current_user_id() );
		$url = $new && $new['att'] ? wp_get_attachment_url( $new['att'] ) : '';
		$old = apt_ovl_download_link( $page->post_content );
		$ok  = 0;
		if ( $url && $old ) {
			$content = str_replace( $old, esc_url( $url ), $page->post_content );
			$ok      = is_wp_error( wp_update_post( wp_slash( array( 'ID' => $page->ID, 'post_content' => $content ) ), true ) ) ? 0 : 1;
		}
		wp_safe_redirect( apt_ovl_url( array( 'msg' => $ok ? 'pdf' : 'nopdf' ) ) );
		exit;
	}
	wp_safe_redirect( apt_ovl_url() );
	exit;
} );

function apt_ovl_screen() {
	$page = apt_ovl_page();
	echo '<div class="wrap apt-ovl"><h1>' . esc_html__( 'Overview links', 'akseki-vi' ) . '</h1>';
	if ( ! $page ) {
		echo '<p>' . esc_html( sprintf( 'No page with the address /%s/ was found.', APT_OVL_SLUG ) ) . '</p></div>';
		return;
	}
	if ( ! function_exists( 'apt_mech_compare' ) ) {
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'The theme’s mechanisms list (inc/mechanisms.php) isn’t loaded, so meetings can’t be matched. Documents and outside bodies still are.', 'akseki-vi' ) . '</p></div>';
	}
	$msgs = array(
		'stale'    => array( 'error', 'The page changed since this list was made. Here is a fresh list; nothing was saved.' ),
		'unread'   => array( 'error', 'The PDF couldn’t be read. Upload a PDF with text in it (not a scan), under 8 MB.' ),
		'compared' => array( 'success', 'Compared. See “New edition” below.' ),
		'pdf'      => array( 'success', 'The Download PDF button now opens the new file.' ),
		'nopdf'    => array( 'error', 'The Download PDF link wasn’t found on the page, so nothing was changed.' ),
		'textread' => array( 'success', 'Word file read. Check “Update the page text” below, then replace.' ),
		'textdone' => array( 'success', 'The page text was replaced and a revision saved (Edit page → Revisions to undo). Now add the links below.' ),
	);
	$msg = isset( $_GET['msg'] ) ? sanitize_key( $_GET['msg'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- display only
	if ( 'applied' === $msg ) {
		$n = isset( $_GET['n'] ) ? (int) $_GET['n'] : 0; // phpcs:ignore WordPress.Security.NonceVerification
		echo $n > 0 ? '<div class="notice notice-success"><p>' . esc_html( sprintf( _n( '%d link added. A revision was saved: ', '%d links added. A revision was saved: ', $n, 'akseki-vi' ), $n ) ) . '<a href="' . esc_url( get_edit_post_link( $page->ID ) ) . '">' . esc_html__( 'Edit page → Revisions', 'akseki-vi' ) . '</a>.</p></div>' : '<div class="notice notice-' . ( $n < 0 ? 'error' : 'info' ) . '"><p>' . esc_html( $n < 0 ? 'The page couldn’t be saved.' : 'Nothing was ticked, so nothing changed.' ) . '</p></div>';
	} elseif ( 'texterr' === $msg ) {
		echo '<div class="notice notice-error"><p>' . esc_html( (string) get_transient( 'apt_ovl_err_' . get_current_user_id() ) ) . '</p></div>';
	} elseif ( isset( $msgs[ $msg ] ) ) {
		echo '<div class="notice notice-' . esc_attr( $msgs[ $msg ][0] ) . '"><p>' . esc_html( $msgs[ $msg ][1] ) . '</p></div>';
	}

	$first  = ! isset( $_GET['all'] ); // phpcs:ignore WordPress.Security.NonceVerification
	$blocks = apt_ovl_suggest_page( $page->post_content, $first );
	$all    = array();
	$links  = 0;
	foreach ( apt_ovl_blocks( $page->post_content ) as $b ) {
		$links += count( $b['links'] );
	}
	foreach ( $blocks as $b ) {
		$all = array_merge( $all, $b['sug'] );
	}
	$count = function ( $f ) use ( $all ) {
		return count( array_filter( $all, $f ) );
	};
	$posts   = $count( function ( $s ) { return $s['href'] && ! in_array( $s['kind'], array( 'outside body', 'mechanism' ), true ); } );
	$mechs   = $count( function ( $s ) { return 'mechanism' === $s['kind']; } );
	$outside = $count( function ( $s ) { return 'outside body' === $s['kind']; } );
	$none    = $count( function ( $s ) { return ! $s['href']; } );

	echo '<style>
.apt-ovl .box{background:#fff;border:1px solid #c3c4c7;padding:12px 16px;margin:0 0 14px;max-width:1100px}
.apt-ovl .chips span{display:inline-block;margin:0 8px 6px 0;padding:3px 10px;border-radius:12px;background:#f0f6fc;border:1px solid #c5d9ed}
.apt-ovl .warn{border-left:4px solid #d63638}
.apt-ovl mark{padding:0 2px;border-radius:3px}.apt-ovl mark.ok{background:#d1f0d9}.apt-ovl mark.out{background:#dbe9fb}.apt-ovl mark.cat{background:#fcf0c3}.apt-ovl mark.none{background:#eee;color:#50575e;text-decoration:underline dotted}
.apt-ovl .para{background:#fff;border:1px solid #dcdcde;padding:10px 14px;margin:0 0 8px;max-width:1100px}.apt-ovl .para p{margin:0 0 6px}
.apt-ovl .para ul{margin:0;padding:6px 0 0;border-top:1px solid #f0f0f1}.apt-ovl .para li{margin:2px 0}
.apt-ovl .t{color:#2271b1}.apt-ovl .no{color:#646970;font-style:italic}.apt-ovl h3.sec{margin:22px 0 8px}
.apt-ovl .ovl-diff td{vertical-align:top;font-size:13px}.apt-ovl del{background:#fbd5d5;text-decoration:line-through}.apt-ovl ins{background:#d1f0d9;text-decoration:none}.apt-ovl .k{font-weight:600;white-space:nowrap}
</style>';

	// Summary.
	echo '<div class="box chips"><strong>' . esc_html__( 'Suggested links', 'akseki-vi' ) . '</strong> <a href="' . esc_url( get_permalink( $page->ID ) ) . '">' . esc_html( get_the_title( $page->ID ) ) . '</a><br>';
	echo '<span><b>' . (int) $posts . '</b> to posts on this site</span><span><b>' . (int) $mechs . '</b> to a mechanism’s meetings</span><span><b>' . (int) $outside . '</b> to outside bodies</span><span><b>' . (int) $none . '</b> mentioned, not on this site</span><span>On the page now: <b>' . (int) $links . '</b> links</span>';
	echo '<div style="margin-top:6px"><mark class="ok">a post</mark> <mark class="cat">a mechanism’s meetings</mark> <mark class="out">outside body</mark> <mark class="none">no post on the site</mark> · ';
	echo $first ? '<a href="' . esc_url( apt_ovl_url( array( 'all' => 1 ) ) ) . '">' . esc_html__( 'Show every mention (now: first mention in each section)', 'akseki-vi' ) . '</a>' : '<a href="' . esc_url( apt_ovl_url() ) . '">' . esc_html__( 'First mention in each section only', 'akseki-vi' ) . '</a>';
	echo '</div></div>';

	// Link check.
	$issues = apt_ovl_check( $page->post_content );
	echo '<div class="box' . ( $issues ? ' warn' : '' ) . '"><strong>' . esc_html__( 'Link check', 'akseki-vi' ) . '</strong> ';
	if ( $issues ) {
		echo '<ul style="margin:6px 0 0 18px;list-style:disc">';
		foreach ( $issues as $x ) {
			echo '<li>“' . esc_html( $x[0]['text'] ) . '”: ' . esc_html( $x[1] ) . ' <code style="font-size:11px">' . esc_html( $x[0]['href'] ) . '</code></li>';
		}
		echo '</ul><p class="description">' . esc_html__( 'Fix these in the page editor.', 'akseki-vi' ) . '</p>';
	} else {
		echo esc_html( sprintf( 'All %d links on the page go to a page that exists, with matching numbers and years.', $links ) );
	}
	echo '</div>';

	// Review and apply.
	echo '<form method="post">' . wp_nonce_field( 'apt_ovl', '_wpnonce', true, false ) . '<input type="hidden" name="apt_ovl_do" value="apply"><input type="hidden" name="apt_ovl_hash" value="' . esc_attr( md5( $page->post_content ) ) . '">' . ( $first ? '<input type="hidden" name="apt_ovl_first" value="1">' : '' );
	if ( ! $all ) {
		echo '<div class="box">' . esc_html__( 'No new links to suggest.', 'akseki-vi' ) . '</div>';
	} else {
		echo '<div class="box"><strong>' . esc_html__( 'Review', 'akseki-vi' ) . '</strong> ' . esc_html__( 'Untick any you don’t want. Unticked ones marked “check” have several possible posts.', 'akseki-vi' ) . ' <a href="#" onclick="document.querySelectorAll(\'.apt-ovl input[name^=apt_ovl_keys]:not(:disabled)\').forEach(function(c){c.checked=true});return false">' . esc_html__( 'Tick all', 'akseki-vi' ) . '</a> · <a href="#" onclick="document.querySelectorAll(\'.apt-ovl input[name^=apt_ovl_keys]\').forEach(function(c){c.checked=false});return false">' . esc_html__( 'Untick all', 'akseki-vi' ) . '</a></div>';
		$pending = '';
		foreach ( $blocks as $b ) {
			if ( 'h' === $b['tag'][0] ) {
				$pending = '<h3 class="sec">' . esc_html( $b['text'] ) . '</h3>';
				continue;
			}
			if ( ! $b['sug'] ) {
				continue;
			}
			echo $pending; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above
			$pending = '';
			$t = $b['text'];
			$i = 0;
			$h = '';
			$items = '';
			foreach ( $b['sug'] as $s ) {
				$cls = ! $s['href'] ? 'none' : ( 'outside body' === $s['kind'] ? 'out' : ( 'mechanism' === $s['kind'] ? 'cat' : 'ok' ) );
				$h  .= esc_html( substr( $t, $i, $s['s'] - $i ) ) . '<mark class="' . $cls . '" title="' . esc_attr( $s['href'] ? $s['title'] : $s['how'] ) . '">' . esc_html( $s['phrase'] ) . '</mark>';
				$i   = $s['e'];
				$items .= '<li><label><input type="checkbox" name="apt_ovl_keys[]" value="' . esc_attr( $s['key'] ) . '"' . ( ! $s['href'] ? ' disabled' : ( 'check' === $s['how'] ? '' : ' checked' ) ) . '> <b>' . esc_html( $s['phrase'] ) . '</b> → ';
				$items .= $s['href'] ? '<a class="t" href="' . esc_url( $s['href'] ) . '" target="_blank" rel="noopener">' . esc_html( mb_strimwidth( $s['title'], 0, 110, '…' ) ) . '</a>' . ( 'check' === $s['how'] ? ' <span class="no">(check)</span>' : '' ) : '<span class="no">' . esc_html( $s['how'] ) . '</span>';
				$items .= '</label></li>';
			}
			$h .= esc_html( substr( $t, $i ) );
			echo '<div class="para"><p>' . $h . '</p><ul>' . $items . '</ul></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts
		}
		echo '<p><button class="button button-primary">' . esc_html__( 'Add the ticked links to the page', 'akseki-vi' ) . '</button> <span class="description">' . esc_html__( 'Only the ticked phrases change; a revision is saved, so it can be undone.', 'akseki-vi' ) . '</span></p>';
	}
	echo '</form>';

	// New edition.
	echo '<div class="box" id="apt-ovl-new" style="margin-top:24px"><strong>' . esc_html__( 'New edition (optional)', 'akseki-vi' ) . '</strong><p>' . esc_html__( 'Upload the new Overview PDF to see what changed, sentence by sentence. Paste the new text into the page as usual, then come back here for the links.', 'akseki-vi' ) . '</p>';
	echo '<form method="post" enctype="multipart/form-data">' . wp_nonce_field( 'apt_ovl', '_wpnonce', true, false ) . '<input type="hidden" name="apt_ovl_do" value="compare"><input type="file" name="apt_ovl_file" accept=".pdf,application/pdf" required> <button class="button">' . esc_html__( 'Compare with the page', 'akseki-vi' ) . '</button></form>';
	$new = get_transient( 'apt_ovl_new_' . get_current_user_id() );
	if ( $new ) {
		$items = $new['diff']['items'];
		$c     = array_count_values( wp_list_pluck( $items, 0 ) );
		echo '<p style="margin-top:12px"><b>' . esc_html( $new['name'] ) . '</b>: ' . esc_html( sprintf( '%d sentences · %d the same as the page · %d changed · %d new · %d not in the new edition', $new['diff']['total'], $new['diff']['same'], isset( $c['changed'] ) ? $c['changed'] : 0, isset( $c['new'] ) ? $c['new'] : 0, isset( $c['removed'] ) ? $c['removed'] : 0 ) ) . ( $new['diff']['skipped'] ? esc_html( sprintf( ' (%d lines of the cover and title pages left out)', $new['diff']['skipped'] ) ) : '' ) . '</p>';
		if ( $items ) {
			$label = array( 'changed' => 'Changed', 'new' => 'New', 'removed' => 'Not in the new edition' );
			echo '<table class="widefat striped ovl-diff"><thead><tr><th style="width:100px"></th><th>' . esc_html__( 'On the page now', 'akseki-vi' ) . '</th><th>' . esc_html__( 'New edition', 'akseki-vi' ) . '</th><th style="width:24%">' . esc_html__( 'In the page paragraph', 'akseki-vi' ) . '</th></tr></thead><tbody>';
			foreach ( $items as $x ) {
				list( $o, $w ) = 'changed' === $x[0] ? apt_ovl_word_diff( $x[1], $x[2] ) : array( esc_html( $x[1] ), esc_html( $x[2] ) );
				echo '<tr><td class="k">' . esc_html( $label[ $x[0] ] ) . '</td><td>' . $o . '</td><td>' . $w . '</td><td class="description">' . esc_html( $x[3] ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped word by word
			}
			echo '</tbody></table>';
		}
		if ( $new['att'] ) {
			$cur = apt_ovl_download_link( $page->post_content );
			$url = wp_get_attachment_url( $new['att'] );
			if ( $cur && $url && $cur !== $url ) {
				echo '<form method="post" style="margin-top:10px">' . wp_nonce_field( 'apt_ovl', '_wpnonce', true, false ) . '<input type="hidden" name="apt_ovl_do" value="pdf"><button class="button">' . esc_html__( 'Use this PDF for the Download PDF button', 'akseki-vi' ) . '</button> <span class="description">' . esc_html( sprintf( 'Now: %s', wp_basename( $cur ) ) ) . '</span></form>';
			}
		}
	}
	echo '</div>';

	// Update the page text from a Word file.
	echo '<div class="box" id="apt-ovl-text"><strong>' . esc_html__( 'Update the page text', 'akseki-vi' ) . '</strong><p>' . esc_html__( 'Upload the new Overview as a Word (.docx) file with the four section headings. Each section’s paragraphs are replaced in place; the cards, images, shortcodes and the Download button stay. A revision is saved.', 'akseki-vi' ) . '</p>';
	echo '<form method="post" enctype="multipart/form-data">' . wp_nonce_field( 'apt_ovl', '_wpnonce', true, false ) . '<input type="hidden" name="apt_ovl_do" value="textdoc"><input type="file" name="apt_ovl_doc" accept=".docx" required> <button class="button">' . esc_html__( 'Read the Word file', 'akseki-vi' ) . '</button></form>';
	$doc = get_transient( 'apt_ovl_text_' . get_current_user_id() );
	if ( $doc ) {
		$map    = apt_ovl_text_slots( $page->post_content );
		$labels = array_merge( array( 'in' => 'Opening' ), apt_ovl_sections(), array( 'tr' => 'Track 1.5 and Track 2' ) );
		echo '<table class="widefat striped" style="margin-top:12px"><thead><tr><th>' . esc_html__( 'Section', 'akseki-vi' ) . '</th><th>' . esc_html__( 'Paragraphs on the page now', 'akseki-vi' ) . '</th><th>' . esc_html__( 'In the Word file', 'akseki-vi' ) . '</th></tr></thead><tbody>';
		foreach ( $labels as $k => $label ) {
			echo '<tr><td>' . esc_html( $label ) . '</td><td>' . count( $map['slots'][ $k ] ) . '</td><td>' . count( $doc['text'][ $k ] ) . '</td></tr>';
		}
		echo '</tbody></table>';
		echo '<details style="margin-top:10px"><summary>' . esc_html( sprintf( 'The new text (%s)', $doc['name'] ) ) . '</summary><div style="max-height:420px;overflow:auto;background:#fff;border:1px solid #dcdcde;padding:4px 14px;margin-top:6px">';
		foreach ( $labels as $k => $label ) {
			echo '<h4>' . esc_html( $label ) . '</h4>';
			foreach ( $doc['text'][ $k ] as $p ) {
				echo '<p>' . wp_kses( $p, array( 'a' => array( 'href' => true ), 'em' => array(), 'sup' => array() ) ) . '</p>';
			}
		}
		echo '</div></details>';
		$missing = array_diff_key( apt_ovl_sections(), $map['heads'] );
		if ( $missing ) {
			echo '<p class="description" style="color:#b32d2e">' . esc_html( sprintf( 'The page has no “%s” heading, so the text can’t be placed.', reset( $missing ) ) ) . '</p>';
		} else {
			echo '<form method="post" style="margin-top:10px" onsubmit="return confirm(\'Replace the page text with the Word file? A revision is saved, so it can be undone.\')">' . wp_nonce_field( 'apt_ovl', '_wpnonce', true, false ) . '<input type="hidden" name="apt_ovl_do" value="textapply"><input type="hidden" name="apt_ovl_hash" value="' . esc_attr( md5( $page->post_content ) ) . '"><button class="button button-primary">' . esc_html__( 'Replace the page text', 'akseki-vi' ) . '</button></form>';
		}
	}
	echo '</div></div>';
}
