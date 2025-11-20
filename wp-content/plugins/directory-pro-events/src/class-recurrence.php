<?php

declare(strict_types=1);

namespace DPRO;
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Simple RRULE parser & expander supporting FREQ=DAILY|WEEKLY|MONTHLY with INTERVAL, COUNT, UNTIL
 * start_date must be in 'Y-m-d H:i' or ISO format parsable by strtotime()
 */

class Recurrence {
    public static function parse_rrule( $rrule ) {
        $parts = explode(';', $rrule);
        $out = array();
        foreach ( $parts as $p ) {
            if ( strpos( $p, '=' ) === false ) continue;
            list( $k, $v ) = explode('=', $p, 2);
            $out[strtoupper($k)] = $v;
        }
        return $out;
    }

    public static function expand( $start, $rrule, $range_start = '', $range_end = '' ) {
        $start_ts = strtotime( $start );
        if ( ! $start_ts ) return array();
        $rule = self::parse_rrule( $rrule );
        $freq = isset( $rule['FREQ'] ) ? strtoupper($rule['FREQ']) : 'DAILY';
        $interval = isset( $rule['INTERVAL'] ) ? max(1,intval($rule['INTERVAL'])) : 1;
        $count = isset( $rule['COUNT'] ) ? intval($rule['COUNT']) : 0;
        $until = isset( $rule['UNTIL'] ) ? strtotime($rule['UNTIL']) : 0;
        $occ = array();
        $current = $start_ts;
        $i = 0;
        $range_start_ts = $range_start ? strtotime($range_start) : 0;
        $range_end_ts = $range_end ? strtotime($range_end) : 0;
        // support BYDAY and BYMONTHDAY
        $byday = isset( $rule['BYDAY'] ) ? explode(',', strtoupper($rule['BYDAY'])) : array();
        $bymonth = isset( $rule['BYMONTH'] ) ? array_map('intval', explode(',', $rule['BYMONTH'])) : array();
        $bysetpos = isset( $rule['BYSETPOS'] ) ? array_map('intval', explode(',', $rule['BYSETPOS'])) : array();
        $bymonthday = isset( $rule['BYMONTHDAY'] ) ? explode(',', $rule['BYMONTHDAY']) : array();
        while ( true ) {
            if ( $count && $i >= $count ) break;
            if ( $until && $current > $until ) break;
            // check BYMONTH constraint
            if ( ! empty( $bymonth ) ) {
                if ( ! in_array( intval(date('n', $current)), $bymonth ) ) { $add = false; }
            }
            // BYSETPOS support (simple): for MONTHLY freq when BYDAY present, pick positions like first/second/last occurrence in month
            if ( $add && ! empty( $bysetpos ) && strtoupper($freq) === 'MONTHLY' && ! empty( $byday ) ) {
                // compute all candidate days in this month matching BYDAY
                $month = intval(date('n', $current)); $year = intval(date('Y', $current));
                $candidates = array();
                $days_in_month = intval(date('t', strtotime($year . '-' . $month . '-01')));
                for ( $d = 1; $d <= $days_in_month; $d++ ) {
                    $tsd = strtotime($year . '-' . $month . '-' . $d . ' ' . date('H:i:s',$current));
                    $day3 = strtoupper( substr( date('D', $tsd), 0, 3 ) );
                    if ( in_array( $day3, $byday ) ) $candidates[] = $tsd;
                }
                if ( ! empty( $candidates ) ) {
                    $selected = array();
                    foreach ( $bysetpos as $pos ) {
                        if ( $pos > 0 ) { $idx = $pos - 1; if ( isset($candidates[$idx]) ) $selected[] = $candidates[$idx]; }
                        else { $idx = count($candidates) + $pos; if ( isset($candidates[$idx]) ) $selected[] = $candidates[$idx]; }
                    }
                    // if current is not in selected set, do not add
                    if ( ! in_array( $current, $selected ) ) { $add = false; }
                }
            }
            // check BYDAY / BYMONTHDAY constraints
            $add = true;
            if ( ! empty( $byday ) ) {
                $w = strtoupper( date('D', $current) );
                $map = array('MON'=>'Mon','TUE'=>'Tue','WED'=>'Wed','THU'=>'Thu','FRI'=>'Fri','SAT'=>'Sat','SUN'=>'Sun');
                $day3 = strtoupper( substr($w,0,3) );
                if ( ! in_array( $day3, $byday ) ) $add = false;
            }
            if ( ! empty( $bymonthday ) ) {
                $mday = intval( date('j', $current) );
                $ok = false;
                foreach ( $bymonthday as $md ) {
                    if ( intval($md) === $mday ) { $ok = true; break; }
                }
                if ( ! $ok ) $add = false;
            }
            // check range and add
            if ( $add && ( ( !$range_start_ts || $current >= $range_start_ts ) && ( !$range_end_ts || $current <= $range_end_ts ) ) ) {
                $occ[] = gmdate('Y-m-d H:i:s', $current);
            }
            $i++;
            // advance
            if ( $freq === 'DAILY' ) {
                $current = strtotime( '+' . $interval . ' days', $current );
            } elseif ( $freq === 'WEEKLY' ) {
                $current = strtotime( '+' . (7 * $interval) . ' days', $current );
            } elseif ( $freq === 'MONTHLY' ) {
                $current = strtotime( '+' . $interval . ' months', $current );
            } else {
                // unsupported freq, break
                break;
            }
            // safety
            if ( $i > 1000 ) break;
        }
        return $occ;
    }
}
