<?php

namespace TinQL\Vendor\Snowball;
// Generated from tamil.sbl by Snowball 3.2.1 - https://snowballstem.org/

class SnowballTamilStemmer extends SnowballStemmer
{
    private const A_0 = [
        ["\u{B95}", -1, -1],
        ["\u{B99}", -1, -1],
        ["\u{B9A}", -1, -1],
        ["\u{B9E}", -1, -1],
        ["\u{BA4}", -1, -1],
        ["\u{BA8}", -1, -1],
        ["\u{BAA}", -1, -1],
        ["\u{BAE}", -1, -1],
        ["\u{BAF}", -1, -1],
        ["\u{BB5}", -1, -1]
    ];

    private const A_1 = [
        ["\u{BA8}\u{BCD}\u{BA4}\u{BCD}", -1, -1],
        ["\u{BA8}\u{BCD}", -1, -1],
        ["\u{BA8}\u{BCD}\u{BA4}", -1, -1]
    ];

    private const A_2 = [
        ["\u{BC0}", -1, -1],
        ["\u{BC8}", -1, -1],
        ["\u{BBF}", -1, -1]
    ];

    private const A_3 = [
        ["\u{B95}", -1, -1],
        ["\u{B9A}", -1, -1],
        ["\u{B9F}", -1, -1],
        ["\u{BA4}", -1, -1],
        ["\u{BAA}", -1, -1],
        ["\u{BB1}", -1, -1]
    ];

    private const A_4 = [
        ["\u{BAF}", -1, -1],
        ["\u{BB0}", -1, -1],
        ["\u{BB2}", -1, -1],
        ["\u{BB3}", -1, -1],
        ["\u{BB4}", -1, -1],
        ["\u{BB5}", -1, -1]
    ];

    private const A_5 = [
        ["\u{B99}", -1, -1],
        ["\u{B9E}", -1, -1],
        ["\u{BA3}", -1, -1],
        ["\u{BA8}", -1, -1],
        ["\u{BA9}", -1, -1],
        ["\u{BAE}", -1, -1]
    ];

    private const A_6 = [
        ["\u{BB5}\u{BCD}", -1, -1],
        ["\u{BAF}", -1, -1],
        ["\u{BB5}", -1, -1]
    ];

    private const A_7 = [
        ["\u{BC0}", -1, -1],
        ["\u{BC1}", -1, -1],
        ["\u{BC2}", -1, -1],
        ["\u{BC6}", -1, -1],
        ["\u{BC7}", -1, -1],
        ["\u{BC8}", -1, -1],
        ["\u{BBE}", -1, -1],
        ["\u{BBF}", -1, -1]
    ];

    private const A_8 = [
        ["\u{B85}", -1, -1],
        ["\u{B87}", -1, -1],
        ["\u{B89}", -1, -1]
    ];

    private const A_9 = [
        ["\u{BC7}", -1, -1],
        ["\u{BCB}", -1, -1],
        ["\u{BBE}", -1, -1]
    ];

    private const A_10 = [
        ["\u{BAA}\u{BBF}", -1, -1],
        ["\u{BB5}\u{BBF}", -1, -1]
    ];

    private const A_11 = [
        ["\u{BAA}\u{B9F}\u{BCD}\u{B9F}\u{BC1}", -1, -1],
        ["\u{BB5}\u{BBF}\u{B9F}\u{BCD}\u{B9F}\u{BC1}", -1, -1],
        ["\u{BAA}\u{B9F}\u{BC1}", -1, -1],
        ["\u{BB5}\u{BBF}\u{B9F}\u{BC1}", -1, -1],
        ["\u{BAA}\u{B9F}\u{BCD}\u{B9F}\u{BA4}\u{BC1}", -1, -1],
        ["\u{BC6}\u{BB2}\u{BCD}\u{BB2}\u{BBE}\u{BAE}\u{BCD}", -1, -1],
        ["\u{BAA}\u{B9F}\u{BCD}\u{B9F}", -1, -1],
        ["\u{BAA}\u{B9F}\u{BCD}\u{B9F}\u{BA3}", -1, -1],
        ["\u{BA4}\u{BBE}\u{BA9}", -1, -1],
        ["\u{BAA}\u{B9F}\u{BBF}\u{BA4}\u{BBE}\u{BA9}", 8, -1],
        ["\u{B95}\u{BC1}\u{BB0}\u{BBF}\u{BAF}", -1, -1],
        ["\u{BAA}\u{B9F}\u{BBF}", -1, -1],
        ["\u{BAA}\u{BB1}\u{BCD}\u{BB1}\u{BBF}", -1, -1]
    ];

    private const A_12 = [
        ["\u{BAA}\u{B9F}\u{BC1}", -1, -1],
        ["\u{B95}\u{BCA}\u{BA3}\u{BCD}\u{B9F}\u{BBF}\u{BB0}\u{BCD}", -1, -1]
    ];

    private const A_13 = [
        ["\u{B85}", -1, -1],
        ["\u{B86}", -1, -1],
        ["\u{B87}", -1, -1],
        ["\u{B88}", -1, -1],
        ["\u{B89}", -1, -1],
        ["\u{B8A}", -1, -1],
        ["\u{B8E}", -1, -1],
        ["\u{B8F}", -1, -1],
        ["\u{B90}", -1, -1],
        ["\u{B92}", -1, -1],
        ["\u{B93}", -1, -1],
        ["\u{B94}", -1, -1]
    ];

    private const A_14 = [
        ["\u{B95}\u{BBF}\u{BA9}\u{BCD}\u{BB1}\u{BCD}", -1, -1],
        ["\u{BBE}\u{BA8}\u{BBF}\u{BA9}\u{BCD}\u{BB1}\u{BCD}", -1, -1],
        ["\u{B95}\u{BBF}\u{BB1}\u{BCD}", -1, -1],
        ["\u{B95}\u{BBF}\u{BA9}\u{BCD}\u{BB1}", -1, -1],
        ["\u{BBE}\u{BA8}\u{BBF}\u{BA9}\u{BCD}\u{BB1}", -1, -1],
        ["\u{B95}\u{BBF}\u{BB1}", -1, -1]
    ];

    private bool $B_found_vetrumai_urupu = false;



    protected function r_fix_va_start(): bool
    {
        $v_1 = $this->cursor;
        $v_2 = $this->cursor;
        $v_3 = $this->cursor;
        if (!($this->eq_s("\u{BB5}\u{BCB}"))) {
            $this->cursor = $v_3;
            goto lab1;
        }
    lab1:
        $this->cursor = $v_2;
        $this->bra = $this->cursor;
        if (!($this->eq_s("\u{BB5}\u{BCB}"))) {
            goto lab0;
        }
        $this->ket = $this->cursor;
        $this->slice_from("\u{B93}");
        goto lab2;
    lab0:
        $this->cursor = $v_1;
        $v_4 = $this->cursor;
        $v_5 = $this->cursor;
        if (!($this->eq_s("\u{BB5}\u{BCA}"))) {
            $this->cursor = $v_5;
            goto lab4;
        }
    lab4:
        $this->cursor = $v_4;
        $this->bra = $this->cursor;
        if (!($this->eq_s("\u{BB5}\u{BCA}"))) {
            goto lab3;
        }
        $this->ket = $this->cursor;
        $this->slice_from("\u{B92}");
        goto lab2;
    lab3:
        $this->cursor = $v_1;
        $v_6 = $this->cursor;
        $v_7 = $this->cursor;
        if (!($this->eq_s("\u{BB5}\u{BC1}"))) {
            $this->cursor = $v_7;
            goto lab6;
        }
    lab6:
        $this->cursor = $v_6;
        $this->bra = $this->cursor;
        if (!($this->eq_s("\u{BB5}\u{BC1}"))) {
            goto lab5;
        }
        $this->ket = $this->cursor;
        $this->slice_from("\u{B89}");
        goto lab2;
    lab5:
        $this->cursor = $v_1;
        $v_8 = $this->cursor;
        $v_9 = $this->cursor;
        if (!($this->eq_s("\u{BB5}\u{BC2}"))) {
            $this->cursor = $v_9;
            goto lab7;
        }
    lab7:
        $this->cursor = $v_8;
        $this->bra = $this->cursor;
        if (!($this->eq_s("\u{BB5}\u{BC2}"))) {
            return false;
        }
        $this->ket = $this->cursor;
        $this->slice_from("\u{B8A}");
    lab2:
        return true;
    }


    protected function r_fix_endings(): bool
    {
        $v_1 = $this->cursor;
        while (true) {
            $v_2 = $this->cursor;
            if (!$this->r_fix_ending()) {
                goto lab1;
            }
            continue;
        lab1:
            $this->cursor = $v_2;
            break;
        }
    lab0:
        $this->cursor = $v_1;
        return true;
    }


    protected function r_fix_ending(): bool
    {
        if (mb_strlen($this->current, 'UTF-8') < 4) {
            return false;
        }
        $this->limit_backward = $this->cursor;
        $this->cursor = $this->limit;
        $v_1 = $this->limit - $this->cursor;
        $this->ket = $this->cursor;
        if ($this->find_among_b(self::A_1) === 0) {
            goto lab0;
        }
        $this->bra = $this->cursor;
        $this->slice_del();
        goto lab1;
    lab0:
        $this->cursor = $this->limit - $v_1;
        $this->ket = $this->cursor;
        if (!($this->eq_s_b("\u{BAF}\u{BCD}"))) {
            goto lab2;
        }
        $v_2 = $this->limit - $this->cursor;
        if ($this->find_among_b(self::A_2) === 0) {
            goto lab2;
        }
        $this->cursor = $this->limit - $v_2;
        $this->bra = $this->cursor;
        $this->slice_del();
        goto lab1;
    lab2:
        $this->cursor = $this->limit - $v_1;
        $this->ket = $this->cursor;
        if (!($this->eq_s_b("\u{B9F}\u{BCD}\u{BAA}\u{BCD}"))) {
            goto lab4;
        }
        goto lab5;
    lab4:
        if (!($this->eq_s_b("\u{B9F}\u{BCD}\u{B95}\u{BCD}"))) {
            goto lab3;
        }
    lab5:
        $this->bra = $this->cursor;
        $this->slice_from("\u{BB3}\u{BCD}");
        goto lab1;
    lab3:
        $this->cursor = $this->limit - $v_1;
        $this->ket = $this->cursor;
        if (!($this->eq_s_b("\u{BA9}\u{BCD}\u{BB1}\u{BCD}"))) {
            goto lab6;
        }
        $this->bra = $this->cursor;
        $this->slice_from("\u{BB2}\u{BCD}");
        goto lab1;
    lab6:
        $this->cursor = $this->limit - $v_1;
        $this->ket = $this->cursor;
        if (!($this->eq_s_b("\u{BB1}\u{BCD}\u{B95}\u{BCD}"))) {
            goto lab7;
        }
        $this->bra = $this->cursor;
        $this->slice_from("\u{BB2}\u{BCD}");
        goto lab1;
    lab7:
        $this->cursor = $this->limit - $v_1;
        $this->ket = $this->cursor;
        if (!($this->eq_s_b("\u{B9F}\u{BCD}\u{B9F}\u{BCD}"))) {
            goto lab8;
        }
        $this->bra = $this->cursor;
        $this->slice_from("\u{B9F}\u{BC1}");
        goto lab1;
    lab8:
        $this->cursor = $this->limit - $v_1;
        if (!$this->B_found_vetrumai_urupu) {
            goto lab9;
        }
        $this->ket = $this->cursor;
        if (!($this->eq_s_b("\u{BA4}\u{BCD}\u{BA4}\u{BCD}"))) {
            goto lab9;
        }
        $v_3 = $this->limit - $this->cursor;
        if (!($this->eq_s_b("\u{BC8}"))) {
            goto lab10;
        }
        goto lab9;
    lab10:
        $this->cursor = $this->limit - $v_3;
        $this->bra = $this->cursor;
        $this->slice_from("\u{BAE}\u{BCD}");
        $this->bra = $this->cursor;
        goto lab1;
    lab9:
        $this->cursor = $this->limit - $v_1;
        $this->ket = $this->cursor;
        if (!($this->eq_s_b("\u{BC1}\u{B95}\u{BCD}"))) {
            goto lab12;
        }
        goto lab13;
    lab12:
        if (!($this->eq_s_b("\u{BC1}\u{B95}\u{BCD}\u{B95}\u{BCD}"))) {
            goto lab11;
        }
    lab13:
        $this->bra = $this->cursor;
        $this->slice_from("\u{BCD}");
        goto lab1;
    lab11:
        $this->cursor = $this->limit - $v_1;
        $this->ket = $this->cursor;
        if (!($this->eq_s_b("\u{BCD}"))) {
            goto lab14;
        }
        if ($this->find_among_b(self::A_3) === 0) {
            goto lab14;
        }
        if (!($this->eq_s_b("\u{BCD}"))) {
            goto lab14;
        }
        if ($this->find_among_b(self::A_3) === 0) {
            goto lab14;
        }
        $this->bra = $this->cursor;
        $this->slice_del();
        goto lab1;
    lab14:
        $this->cursor = $this->limit - $v_1;
        $this->ket = $this->cursor;
        if (!($this->eq_s_b("\u{BC1}\u{B95}\u{BCD}"))) {
            goto lab15;
        }
        $this->bra = $this->cursor;
        $this->slice_from("\u{BCD}");
        goto lab1;
    lab15:
        $this->cursor = $this->limit - $v_1;
        $this->ket = $this->cursor;
        if (!($this->eq_s_b("\u{BCD}"))) {
            goto lab16;
        }
        if ($this->find_among_b(self::A_3) === 0) {
            goto lab16;
        }
        $this->bra = $this->cursor;
        $this->slice_del();
        goto lab1;
    lab16:
        $this->cursor = $this->limit - $v_1;
        $this->ket = $this->cursor;
        if (!($this->eq_s_b("\u{BCD}"))) {
            goto lab17;
        }
        $v_4 = $this->limit - $this->cursor;
        if ($this->find_among_b(self::A_4) === 0) {
            goto lab18;
        }
        goto lab19;
    lab18:
        $this->cursor = $this->limit - $v_4;
        if ($this->find_among_b(self::A_5) === 0) {
            goto lab17;
        }
    lab19:
        if (!($this->eq_s_b("\u{BCD}"))) {
            goto lab17;
        }
        $this->bra = $this->cursor;
        $this->slice_from("\u{BCD}");
        goto lab1;
    lab17:
        $this->cursor = $this->limit - $v_1;
        $this->ket = $this->cursor;
        if ($this->find_among_b(self::A_6) === 0) {
            goto lab20;
        }
        $this->bra = $this->cursor;
        $this->slice_del();
        goto lab1;
    lab20:
        $this->cursor = $this->limit - $v_1;
        $this->ket = $this->cursor;
        if (!($this->eq_s_b("\u{BA9}\u{BC1}"))) {
            goto lab21;
        }
        $v_5 = $this->limit - $this->cursor;
        $v_6 = $this->limit - $this->cursor;
        if ($this->find_among_b(self::A_7) === 0) {
            goto lab22;
        }
        goto lab21;
    lab22:
        $this->cursor = $this->limit - $v_6;
        $this->cursor = $this->limit - $v_5;
        $this->bra = $this->cursor;
        $this->slice_del();
        goto lab1;
    lab21:
        $this->cursor = $this->limit - $v_1;
        $this->ket = $this->cursor;
        if (!($this->eq_s_b("\u{B99}\u{BCD}"))) {
            goto lab23;
        }
        $v_7 = $this->limit - $this->cursor;
        if (!($this->eq_s_b("\u{BC8}"))) {
            goto lab24;
        }
        goto lab23;
    lab24:
        $this->cursor = $this->limit - $v_7;
        $this->bra = $this->cursor;
        $this->slice_from("\u{BAE}\u{BCD}");
        goto lab1;
    lab23:
        $this->cursor = $this->limit - $v_1;
        $this->ket = $this->cursor;
        if (!($this->eq_s_b("\u{B99}\u{BCD}"))) {
            goto lab25;
        }
        $this->bra = $this->cursor;
        $this->slice_del();
        goto lab1;
    lab25:
        $this->cursor = $this->limit - $v_1;
        $this->ket = $this->cursor;
        if (!($this->eq_s_b("\u{BCD}"))) {
            return false;
        }
        $v_8 = $this->limit - $this->cursor;
        $v_9 = $this->limit - $this->cursor;
        if ($this->find_among_b(self::A_7) === 0) {
            goto lab26;
        }
        goto lab27;
    lab26:
        $this->cursor = $this->limit - $v_9;
        if (!($this->eq_s_b("\u{BCD}"))) {
            return false;
        }
    lab27:
        $this->cursor = $this->limit - $v_8;
        $this->bra = $this->cursor;
        $this->slice_del();
    lab1:
        $this->cursor = $this->limit_backward;
        return true;
    }


    public function stem(): bool
    {
        $this->B_found_vetrumai_urupu = false;
        $v_1 = $this->cursor;
        $this->r_fix_ending();
        $this->cursor = $v_1;
        if (mb_strlen($this->current, 'UTF-8') < 5) {
            return false;
        }
        $v_2 = $this->cursor;
        $this->bra = $this->cursor;
        if (!($this->eq_s("\u{B8E}"))) {
            goto lab0;
        }
        if ($this->find_among(self::A_0) === 0) {
            goto lab0;
        }
        if (!($this->eq_s("\u{BCD}"))) {
            goto lab0;
        }
        $this->ket = $this->cursor;
        $this->slice_del();
        $v_3 = $this->cursor;
        $this->r_fix_va_start();
        $this->cursor = $v_3;
    lab0:
        $this->cursor = $v_2;
        $v_4 = $this->cursor;
        $B_found_a_match = false;
        $this->bra = $this->cursor;
        if ($this->find_among(self::A_8) === 0) {
            goto lab1;
        }
        if ($this->find_among(self::A_0) === 0) {
            goto lab1;
        }
        if (!($this->eq_s("\u{BCD}"))) {
            goto lab1;
        }
        $this->ket = $this->cursor;
        $this->slice_del();
        $B_found_a_match = true;
        $v_5 = $this->cursor;
        $this->r_fix_va_start();
        $this->cursor = $v_5;
    lab1:
        $this->cursor = $v_4;
        if (mb_strlen($this->current, 'UTF-8') < 5) {
            goto lab2;
        }
        $B_found_a_match = false;
        $this->limit_backward = $this->cursor;
        $this->cursor = $this->limit;
        $v_6 = $this->limit - $this->cursor;
        $this->ket = $this->cursor;
        if ($this->find_among_b(self::A_9) === 0) {
            goto lab3;
        }
        $this->bra = $this->cursor;
        $this->slice_from("\u{BCD}");
        $B_found_a_match = true;
    lab3:
        $this->cursor = $this->limit - $v_6;
        $this->cursor = $this->limit_backward;
        $this->r_fix_endings();
    lab2:
        $v_7 = $this->cursor;
        $B_found_a_match = false;
        if (mb_strlen($this->current, 'UTF-8') < 5) {
            goto lab4;
        }
        $this->limit_backward = $this->cursor;
        $this->cursor = $this->limit;
        $this->ket = $this->cursor;
        if (!($this->eq_s_b("\u{BC1}\u{BAE}\u{BCD}"))) {
            goto lab4;
        }
        $this->bra = $this->cursor;
        $this->slice_from("\u{BCD}");
        $B_found_a_match = true;
        $this->cursor = $this->limit_backward;
        $v_8 = $this->cursor;
        $this->r_fix_ending();
        $this->cursor = $v_8;
    lab4:
        $this->cursor = $v_7;
        $v_9 = $this->cursor;
        $B_found_a_match = false;
        if (mb_strlen($this->current, 'UTF-8') < 5) {
            goto lab5;
        }
        $this->limit_backward = $this->cursor;
        $this->cursor = $this->limit;
        $v_10 = $this->limit - $this->cursor;
        $v_11 = $this->limit - $this->cursor;
        $this->ket = $this->cursor;
        $v_12 = $this->limit - $this->cursor;
        if (!($this->eq_s_b("\u{BC1}\u{B9F}\u{BA9}\u{BCD}"))) {
            goto lab7;
        }
        goto lab8;
    lab7:
        $this->cursor = $this->limit - $v_12;
        if (!($this->eq_s_b("\u{BBF}\u{BB2}\u{BCD}\u{BB2}\u{BC8}"))) {
            goto lab9;
        }
        goto lab8;
    lab9:
        $this->cursor = $this->limit - $v_12;
        if (!($this->eq_s_b("\u{BBF}\u{B9F}\u{BAE}\u{BCD}"))) {
            goto lab10;
        }
        goto lab8;
    lab10:
        $this->cursor = $this->limit - $v_12;
        if (!($this->eq_s_b("\u{BBF}\u{BA9}\u{BCD}\u{BB1}\u{BBF}"))) {
            goto lab11;
        }
        goto lab8;
    lab11:
        $this->cursor = $this->limit - $v_12;
        if (!($this->eq_s_b("\u{BBE}\u{B95}\u{BBF}"))) {
            goto lab12;
        }
        goto lab8;
    lab12:
        $this->cursor = $this->limit - $v_12;
        if (!($this->eq_s_b("\u{BBE}\u{B95}\u{BBF}\u{BAF}"))) {
            goto lab13;
        }
        goto lab8;
    lab13:
        $this->cursor = $this->limit - $v_12;
        if (!($this->eq_s_b("\u{BC6}\u{BA9}\u{BCD}\u{BB1}\u{BC1}"))) {
            goto lab14;
        }
        goto lab8;
    lab14:
        $this->cursor = $this->limit - $v_12;
        if (!($this->eq_s_b("\u{BC1}\u{BB3}\u{BCD}\u{BB3}"))) {
            goto lab15;
        }
        goto lab8;
    lab15:
        $this->cursor = $this->limit - $v_12;
        if (!($this->eq_s_b("\u{BC1}\u{B9F}\u{BC8}\u{BAF}"))) {
            goto lab16;
        }
        goto lab8;
    lab16:
        $this->cursor = $this->limit - $v_12;
        if (!($this->eq_s_b("\u{BC1}\u{B9F}\u{BC8}"))) {
            goto lab17;
        }
        goto lab8;
    lab17:
        $this->cursor = $this->limit - $v_12;
        if (!($this->eq_s_b("\u{BC6}\u{BA9}\u{BC1}\u{BAE}\u{BCD}"))) {
            goto lab18;
        }
        goto lab8;
    lab18:
        $this->cursor = $this->limit - $v_12;
        if (!($this->eq_s_b("\u{BB2}\u{BCD}\u{BB2}"))) {
            goto lab19;
        }
        $v_13 = $this->limit - $this->cursor;
        $v_14 = $this->limit - $this->cursor;
        if ($this->find_among_b(self::A_7) === 0) {
            goto lab20;
        }
        goto lab19;
    lab20:
        $this->cursor = $this->limit - $v_14;
        $this->cursor = $this->limit - $v_13;
        goto lab8;
    lab19:
        $this->cursor = $this->limit - $v_12;
        if (!($this->eq_s_b("\u{BC6}\u{BA9}"))) {
            goto lab21;
        }
        goto lab8;
    lab21:
        $this->cursor = $this->limit - $v_12;
        if (!($this->eq_s_b("\u{BBE}\u{B95}\u{BBF}"))) {
            goto lab6;
        }
    lab8:
        $this->bra = $this->cursor;
        $this->slice_from("\u{BCD}");
        $B_found_a_match = true;
        $this->cursor = $this->limit - $v_11;
        goto lab22;
    lab6:
        $this->cursor = $this->limit - $v_10;
        $v_15 = $this->limit - $this->cursor;
        $this->ket = $this->cursor;
        if ($this->find_among_b(self::A_11) === 0) {
            goto lab5;
        }
        $this->bra = $this->cursor;
        $this->slice_del();
        $B_found_a_match = true;
        $this->cursor = $this->limit - $v_15;
    lab22:
        $this->cursor = $this->limit_backward;
        $this->r_fix_endings();
    lab5:
        $this->cursor = $v_9;
        $v_16 = $this->cursor;
        $B_found_a_match = false;
        $this->B_found_vetrumai_urupu = false;
        if (mb_strlen($this->current, 'UTF-8') < 5) {
            goto lab23;
        }
        $this->limit_backward = $this->cursor;
        $this->cursor = $this->limit;
        $v_17 = $this->limit - $this->cursor;
        $v_18 = $this->limit - $this->cursor;
        $this->ket = $this->cursor;
        if (!($this->eq_s_b("\u{BA9}\u{BC8}"))) {
            goto lab24;
        }
        $this->bra = $this->cursor;
        $this->slice_del();
        $this->cursor = $this->limit - $v_18;
        goto lab25;
    lab24:
        $this->cursor = $this->limit - $v_17;
        $v_19 = $this->limit - $this->cursor;
        $this->ket = $this->cursor;
        $v_20 = $this->limit - $this->cursor;
        if (!($this->eq_s_b("\u{BBF}\u{BA9}\u{BC8}"))) {
            goto lab28;
        }
        goto lab29;
    lab28:
        if (!($this->eq_s_b("\u{BC8}"))) {
            goto lab27;
        }
    lab29:
        $v_21 = $this->limit - $this->cursor;
        $v_22 = $this->limit - $this->cursor;
        if ($this->find_among_b(self::A_3) === 0) {
            goto lab30;
        }
        goto lab27;
    lab30:
        $this->cursor = $this->limit - $v_22;
        $this->cursor = $this->limit - $v_21;
        goto lab31;
    lab27:
        $this->cursor = $this->limit - $v_20;
        if (!($this->eq_s_b("\u{BC8}"))) {
            goto lab26;
        }
        $v_23 = $this->limit - $this->cursor;
        if ($this->find_among_b(self::A_3) === 0) {
            goto lab26;
        }
        if (!($this->eq_s_b("\u{BCD}"))) {
            goto lab26;
        }
        $this->cursor = $this->limit - $v_23;
    lab31:
        $this->bra = $this->cursor;
        $this->slice_from("\u{BCD}");
        $this->cursor = $this->limit - $v_19;
        goto lab25;
    lab26:
        $this->cursor = $this->limit - $v_17;
        $v_24 = $this->limit - $this->cursor;
        $this->ket = $this->cursor;
        $v_25 = $this->limit - $this->cursor;
        if (!($this->eq_s_b("\u{BCA}\u{B9F}\u{BC1}"))) {
            goto lab33;
        }
        goto lab34;
    lab33:
        $this->cursor = $this->limit - $v_25;
        if (!($this->eq_s_b("\u{BCB}\u{B9F}\u{BC1}"))) {
            goto lab35;
        }
        goto lab34;
    lab35:
        $this->cursor = $this->limit - $v_25;
        if (!($this->eq_s_b("\u{BBF}\u{BB2}\u{BCD}"))) {
            goto lab36;
        }
        goto lab34;
    lab36:
        $this->cursor = $this->limit - $v_25;
        if (!($this->eq_s_b("\u{BBF}\u{BB1}\u{BCD}"))) {
            goto lab37;
        }
        goto lab34;
    lab37:
        $this->cursor = $this->limit - $v_25;
        if (!($this->eq_s_b("\u{BBF}\u{BA9}\u{BCD}"))) {
            goto lab38;
        }
        $v_26 = $this->limit - $this->cursor;
        if (!($this->eq_s_b("\u{BAE}"))) {
            goto lab39;
        }
        goto lab38;
    lab39:
        $this->cursor = $this->limit - $v_26;
        goto lab34;
    lab38:
        $this->cursor = $this->limit - $v_25;
        if (!($this->eq_s_b("\u{BBF}\u{BA9}\u{BCD}\u{BB1}\u{BC1}"))) {
            goto lab40;
        }
        goto lab34;
    lab40:
        $this->cursor = $this->limit - $v_25;
        if (!($this->eq_s_b("\u{BBF}\u{BB0}\u{BC1}\u{BA8}\u{BCD}\u{BA4}\u{BC1}"))) {
            goto lab41;
        }
        goto lab34;
    lab41:
        $this->cursor = $this->limit - $v_25;
        if (!($this->eq_s_b("\u{BB5}\u{BBF}\u{B9F}"))) {
            goto lab42;
        }
        goto lab34;
    lab42:
        $this->cursor = $this->limit - $v_25;
        if (mb_strlen($this->current, 'UTF-8') < 7) {
            goto lab43;
        }
        if (!($this->eq_s_b("\u{BBF}\u{B9F}\u{BAE}\u{BCD}"))) {
            goto lab43;
        }
        goto lab34;
    lab43:
        $this->cursor = $this->limit - $v_25;
        if (!($this->eq_s_b("\u{BBE}\u{BB2}\u{BCD}"))) {
            goto lab44;
        }
        goto lab34;
    lab44:
        $this->cursor = $this->limit - $v_25;
        if (!($this->eq_s_b("\u{BC1}\u{B9F}\u{BC8}"))) {
            goto lab45;
        }
        goto lab34;
    lab45:
        $this->cursor = $this->limit - $v_25;
        if (!($this->eq_s_b("\u{BBE}\u{BAE}\u{BB2}\u{BCD}"))) {
            goto lab46;
        }
        goto lab34;
    lab46:
        $this->cursor = $this->limit - $v_25;
        if (!($this->eq_s_b("\u{BB2}\u{BCD}"))) {
            goto lab47;
        }
        $v_27 = $this->limit - $this->cursor;
        $v_28 = $this->limit - $this->cursor;
        if ($this->find_among_b(self::A_7) === 0) {
            goto lab48;
        }
        goto lab47;
    lab48:
        $this->cursor = $this->limit - $v_28;
        $this->cursor = $this->limit - $v_27;
        goto lab34;
    lab47:
        $this->cursor = $this->limit - $v_25;
        if (!($this->eq_s_b("\u{BC1}\u{BB3}\u{BCD}"))) {
            goto lab32;
        }
    lab34:
        $this->bra = $this->cursor;
        $this->slice_from("\u{BCD}");
        $this->cursor = $this->limit - $v_24;
        goto lab25;
    lab32:
        $this->cursor = $this->limit - $v_17;
        $v_29 = $this->limit - $this->cursor;
        $this->ket = $this->cursor;
        if (!($this->eq_s_b("\u{B95}\u{BA3}\u{BCD}"))) {
            goto lab50;
        }
        goto lab51;
    lab50:
        if (!($this->eq_s_b("\u{BAE}\u{BC1}\u{BA9}\u{BCD}"))) {
            goto lab52;
        }
        goto lab51;
    lab52:
        if (!($this->eq_s_b("\u{BAE}\u{BC7}\u{BB2}\u{BCD}"))) {
            goto lab53;
        }
        goto lab51;
    lab53:
        if (!($this->eq_s_b("\u{BAE}\u{BC7}\u{BB1}\u{BCD}"))) {
            goto lab54;
        }
        goto lab51;
    lab54:
        if (!($this->eq_s_b("\u{B95}\u{BC0}\u{BB4}\u{BCD}"))) {
            goto lab55;
        }
        goto lab51;
    lab55:
        if (!($this->eq_s_b("\u{BAA}\u{BBF}\u{BA9}\u{BCD}"))) {
            goto lab56;
        }
        goto lab51;
    lab56:
        if (!($this->eq_s_b("\u{BA4}\u{BC1}"))) {
            goto lab49;
        }
        $v_30 = $this->limit - $this->cursor;
        $v_31 = $this->limit - $this->cursor;
        if ($this->find_among_b(self::A_7) === 0) {
            goto lab57;
        }
        goto lab49;
    lab57:
        $this->cursor = $this->limit - $v_31;
        $this->cursor = $this->limit - $v_30;
    lab51:
        $this->bra = $this->cursor;
        $this->slice_del();
        $this->cursor = $this->limit - $v_29;
        goto lab25;
    lab49:
        $this->cursor = $this->limit - $v_17;
        $v_32 = $this->limit - $this->cursor;
        $this->ket = $this->cursor;
        if (!($this->eq_s_b("\u{BC0}"))) {
            goto lab23;
        }
        $this->bra = $this->cursor;
        $this->slice_from("\u{BBF}");
        $this->cursor = $this->limit - $v_32;
    lab25:
        $B_found_a_match = true;
        $this->B_found_vetrumai_urupu = true;
        $v_33 = $this->limit - $this->cursor;
        $this->ket = $this->cursor;
        if (!($this->eq_s_b("\u{BBF}\u{BA9}\u{BCD}"))) {
            goto lab58;
        }
        $this->bra = $this->cursor;
        $this->slice_from("\u{BCD}");
    lab58:
        $this->cursor = $this->limit - $v_33;
        $this->cursor = $this->limit_backward;
        $this->r_fix_endings();
    lab23:
        $this->cursor = $v_16;
        $v_34 = $this->cursor;
        $B_found_a_match = false;
        $this->limit_backward = $this->cursor;
        $this->cursor = $this->limit;
        $v_35 = $this->limit - $this->cursor;
        $this->ket = $this->cursor;
        if (!($this->eq_s_b("\u{BC1}\u{B99}\u{BCD}\u{B95}\u{BB3}\u{BCD}"))) {
            goto lab60;
        }
        $v_36 = $this->limit - $this->cursor;
        $v_37 = $this->limit - $this->cursor;
        if ($this->find_among_b(self::A_3) === 0) {
            goto lab61;
        }
        goto lab60;
    lab61:
        $this->cursor = $this->limit - $v_37;
        $this->cursor = $this->limit - $v_36;
        $this->bra = $this->cursor;
        $this->slice_from("\u{BCD}");
        goto lab62;
    lab60:
        $this->cursor = $this->limit - $v_35;
        $this->ket = $this->cursor;
        if (!($this->eq_s_b("\u{BB1}\u{BCD}\u{B95}\u{BB3}\u{BCD}"))) {
            goto lab63;
        }
        $this->bra = $this->cursor;
        $this->slice_from("\u{BB2}\u{BCD}");
        goto lab62;
    lab63:
        $this->cursor = $this->limit - $v_35;
        $this->ket = $this->cursor;
        if (!($this->eq_s_b("\u{B9F}\u{BCD}\u{B95}\u{BB3}\u{BCD}"))) {
            goto lab64;
        }
        $this->bra = $this->cursor;
        $this->slice_from("\u{BB3}\u{BCD}");
        goto lab62;
    lab64:
        $this->cursor = $this->limit - $v_35;
        $this->ket = $this->cursor;
        if (!($this->eq_s_b("\u{B95}\u{BB3}\u{BCD}"))) {
            goto lab59;
        }
        $this->bra = $this->cursor;
        $this->slice_del();
    lab62:
        $B_found_a_match = true;
        $this->cursor = $this->limit_backward;
    lab59:
        $this->cursor = $v_34;
        $v_38 = $this->cursor;
        if (mb_strlen($this->current, 'UTF-8') < 5) {
            goto lab65;
        }
        $B_found_a_match = false;
        $this->limit_backward = $this->cursor;
        $this->cursor = $this->limit;
        $this->ket = $this->cursor;
        if ($this->find_among_b(self::A_10) === 0) {
            goto lab65;
        }
        $this->bra = $this->cursor;
        $this->slice_del();
        $B_found_a_match = true;
        $this->cursor = $this->limit_backward;
    lab65:
        $this->cursor = $v_38;
        $v_39 = $this->cursor;
        $B_found_a_match = true;
        while (true) {
            $v_40 = $this->cursor;
            if (!$B_found_a_match) {
                goto lab67;
            }
            $B_found_a_match = false;
            if (mb_strlen($this->current, 'UTF-8') < 5) {
                goto lab68;
            }
            $this->limit_backward = $this->cursor;
            $this->cursor = $this->limit;
            $v_41 = $this->limit - $this->cursor;
            $v_42 = $this->limit - $this->cursor;
            $v_43 = $this->limit - $this->cursor;
            $this->ket = $this->cursor;
            if ($this->find_among_b(self::A_12) === 0) {
                goto lab70;
            }
            $this->bra = $this->cursor;
            $this->slice_del();
            $B_found_a_match = true;
            $this->cursor = $this->limit - $v_43;
            goto lab71;
        lab70:
            $this->cursor = $this->limit - $v_42;
            $v_44 = $this->limit - $this->cursor;
            $this->ket = $this->cursor;
            $v_45 = $this->limit - $this->cursor;
            if (!($this->eq_s_b("\u{BAE}\u{BBE}\u{BB0}\u{BCD}"))) {
                goto lab73;
            }
            goto lab74;
        lab73:
            $this->cursor = $this->limit - $v_45;
            if (!($this->eq_s_b("\u{BAE}\u{BBF}\u{BA9}\u{BCD}"))) {
                goto lab75;
            }
            goto lab74;
        lab75:
            $this->cursor = $this->limit - $v_45;
            if (!($this->eq_s_b("\u{BA9}\u{BA9}\u{BCD}"))) {
                goto lab76;
            }
            goto lab74;
        lab76:
            $this->cursor = $this->limit - $v_45;
            if (!($this->eq_s_b("\u{BA9}\u{BBE}\u{BA9}\u{BCD}"))) {
                goto lab77;
            }
            goto lab74;
        lab77:
            $this->cursor = $this->limit - $v_45;
            if (!($this->eq_s_b("\u{BA9}\u{BBE}\u{BB3}\u{BCD}"))) {
                goto lab78;
            }
            goto lab74;
        lab78:
            $this->cursor = $this->limit - $v_45;
            if (!($this->eq_s_b("\u{BA9}\u{BBE}\u{BB0}\u{BCD}"))) {
                goto lab79;
            }
            goto lab74;
        lab79:
            $this->cursor = $this->limit - $v_45;
            if (!($this->eq_s_b("\u{BB5}\u{BA9}\u{BCD}"))) {
                goto lab80;
            }
            $v_46 = $this->limit - $this->cursor;
            $v_47 = $this->limit - $this->cursor;
            if ($this->find_among_b(self::A_13) === 0) {
                goto lab81;
            }
            goto lab80;
        lab81:
            $this->cursor = $this->limit - $v_47;
            $this->cursor = $this->limit - $v_46;
            goto lab74;
        lab80:
            $this->cursor = $this->limit - $v_45;
            if (!($this->eq_s_b("\u{BA9}\u{BB3}\u{BCD}"))) {
                goto lab82;
            }
            goto lab74;
        lab82:
            $this->cursor = $this->limit - $v_45;
            if (!($this->eq_s_b("\u{BB5}\u{BB3}\u{BCD}"))) {
                goto lab83;
            }
            goto lab74;
        lab83:
            $this->cursor = $this->limit - $v_45;
            if (!($this->eq_s_b("\u{BA9}\u{BB0}\u{BCD}"))) {
                goto lab84;
            }
            goto lab74;
        lab84:
            $this->cursor = $this->limit - $v_45;
            if (!($this->eq_s_b("\u{BB5}\u{BB0}\u{BCD}"))) {
                goto lab85;
            }
            goto lab74;
        lab85:
            $this->cursor = $this->limit - $v_45;
            if (!($this->eq_s_b("\u{BA9}"))) {
                goto lab86;
            }
            goto lab74;
        lab86:
            $this->cursor = $this->limit - $v_45;
            if (!($this->eq_s_b("\u{BAA}"))) {
                goto lab87;
            }
            goto lab74;
        lab87:
            $this->cursor = $this->limit - $v_45;
            if (!($this->eq_s_b("\u{B95}"))) {
                goto lab88;
            }
            goto lab74;
        lab88:
            $this->cursor = $this->limit - $v_45;
            if (!($this->eq_s_b("\u{BA4}"))) {
                goto lab89;
            }
            goto lab74;
        lab89:
            $this->cursor = $this->limit - $v_45;
            if (!($this->eq_s_b("\u{BAF}"))) {
                goto lab90;
            }
            goto lab74;
        lab90:
            $this->cursor = $this->limit - $v_45;
            if (!($this->eq_s_b("\u{BAA}\u{BA9}\u{BCD}"))) {
                goto lab91;
            }
            goto lab74;
        lab91:
            $this->cursor = $this->limit - $v_45;
            if (!($this->eq_s_b("\u{BAA}\u{BB3}\u{BCD}"))) {
                goto lab92;
            }
            goto lab74;
        lab92:
            $this->cursor = $this->limit - $v_45;
            if (!($this->eq_s_b("\u{BAA}\u{BB0}\u{BCD}"))) {
                goto lab93;
            }
            goto lab74;
        lab93:
            $this->cursor = $this->limit - $v_45;
            if (!($this->eq_s_b("\u{BA4}\u{BC1}"))) {
                goto lab94;
            }
            $v_48 = $this->limit - $this->cursor;
            $v_49 = $this->limit - $this->cursor;
            if ($this->find_among_b(self::A_7) === 0) {
                goto lab95;
            }
            goto lab94;
        lab95:
            $this->cursor = $this->limit - $v_49;
            $this->cursor = $this->limit - $v_48;
            goto lab74;
        lab94:
            $this->cursor = $this->limit - $v_45;
            if (!($this->eq_s_b("\u{BBF}\u{BB1}\u{BCD}\u{BB1}\u{BC1}"))) {
                goto lab96;
            }
            goto lab74;
        lab96:
            $this->cursor = $this->limit - $v_45;
            if (!($this->eq_s_b("\u{BAA}\u{BAE}\u{BCD}"))) {
                goto lab97;
            }
            goto lab74;
        lab97:
            $this->cursor = $this->limit - $v_45;
            if (!($this->eq_s_b("\u{BA9}\u{BAE}\u{BCD}"))) {
                goto lab98;
            }
            goto lab74;
        lab98:
            $this->cursor = $this->limit - $v_45;
            if (!($this->eq_s_b("\u{BA4}\u{BC1}\u{BAE}\u{BCD}"))) {
                goto lab99;
            }
            goto lab74;
        lab99:
            $this->cursor = $this->limit - $v_45;
            if (!($this->eq_s_b("\u{BB1}\u{BC1}\u{BAE}\u{BCD}"))) {
                goto lab100;
            }
            goto lab74;
        lab100:
            $this->cursor = $this->limit - $v_45;
            if (!($this->eq_s_b("\u{B95}\u{BC1}\u{BAE}\u{BCD}"))) {
                goto lab101;
            }
            goto lab74;
        lab101:
            $this->cursor = $this->limit - $v_45;
            if (!($this->eq_s_b("\u{BA9}\u{BC6}\u{BA9}\u{BCD}"))) {
                goto lab102;
            }
            goto lab74;
        lab102:
            $this->cursor = $this->limit - $v_45;
            if (!($this->eq_s_b("\u{BA9}\u{BC8}"))) {
                goto lab103;
            }
            goto lab74;
        lab103:
            $this->cursor = $this->limit - $v_45;
            if (!($this->eq_s_b("\u{BB5}\u{BC8}"))) {
                goto lab72;
            }
        lab74:
            $this->bra = $this->cursor;
            $this->slice_del();
            $B_found_a_match = true;
            $this->cursor = $this->limit - $v_44;
            goto lab71;
        lab72:
            $this->cursor = $this->limit - $v_42;
            $v_50 = $this->limit - $this->cursor;
            $this->ket = $this->cursor;
            $v_51 = $this->limit - $this->cursor;
            if (!($this->eq_s_b("\u{BBE}\u{BA9}\u{BCD}"))) {
                goto lab105;
            }
            $v_52 = $this->limit - $this->cursor;
            if (!($this->eq_s_b("\u{B9A}"))) {
                goto lab106;
            }
            goto lab105;
        lab106:
            $this->cursor = $this->limit - $v_52;
            goto lab107;
        lab105:
            $this->cursor = $this->limit - $v_51;
            if (!($this->eq_s_b("\u{BBE}\u{BB3}\u{BCD}"))) {
                goto lab108;
            }
            goto lab107;
        lab108:
            $this->cursor = $this->limit - $v_51;
            if (!($this->eq_s_b("\u{BBE}\u{BB0}\u{BCD}"))) {
                goto lab109;
            }
            goto lab107;
        lab109:
            $this->cursor = $this->limit - $v_51;
            if (!($this->eq_s_b("\u{BC7}\u{BA9}\u{BCD}"))) {
                goto lab110;
            }
            goto lab107;
        lab110:
            $this->cursor = $this->limit - $v_51;
            if (!($this->eq_s_b("\u{BBE}"))) {
                goto lab111;
            }
            goto lab107;
        lab111:
            $this->cursor = $this->limit - $v_51;
            if (!($this->eq_s_b("\u{BBE}\u{BAE}\u{BCD}"))) {
                goto lab112;
            }
            goto lab107;
        lab112:
            $this->cursor = $this->limit - $v_51;
            if (!($this->eq_s_b("\u{BC6}\u{BAE}\u{BCD}"))) {
                goto lab113;
            }
            goto lab107;
        lab113:
            $this->cursor = $this->limit - $v_51;
            if (!($this->eq_s_b("\u{BC7}\u{BAE}\u{BCD}"))) {
                goto lab114;
            }
            goto lab107;
        lab114:
            $this->cursor = $this->limit - $v_51;
            if (!($this->eq_s_b("\u{BCB}\u{BAE}\u{BCD}"))) {
                goto lab115;
            }
            goto lab107;
        lab115:
            $this->cursor = $this->limit - $v_51;
            if (!($this->eq_s_b("\u{B95}\u{BC1}\u{BAE}\u{BCD}"))) {
                goto lab116;
            }
            goto lab107;
        lab116:
            $this->cursor = $this->limit - $v_51;
            if (!($this->eq_s_b("\u{BA4}\u{BC1}\u{BAE}\u{BCD}"))) {
                goto lab117;
            }
            goto lab107;
        lab117:
            $this->cursor = $this->limit - $v_51;
            if (!($this->eq_s_b("\u{B9F}\u{BC1}\u{BAE}\u{BCD}"))) {
                goto lab118;
            }
            goto lab107;
        lab118:
            $this->cursor = $this->limit - $v_51;
            if (!($this->eq_s_b("\u{BB1}\u{BC1}\u{BAE}\u{BCD}"))) {
                goto lab119;
            }
            goto lab107;
        lab119:
            $this->cursor = $this->limit - $v_51;
            if (!($this->eq_s_b("\u{BBE}\u{BAF}\u{BCD}"))) {
                goto lab120;
            }
            goto lab107;
        lab120:
            $this->cursor = $this->limit - $v_51;
            if (!($this->eq_s_b("\u{BA9}\u{BC6}\u{BA9}\u{BCD}"))) {
                goto lab121;
            }
            goto lab107;
        lab121:
            $this->cursor = $this->limit - $v_51;
            if (!($this->eq_s_b("\u{BA9}\u{BBF}\u{BB0}\u{BCD}"))) {
                goto lab122;
            }
            goto lab107;
        lab122:
            $this->cursor = $this->limit - $v_51;
            if (!($this->eq_s_b("\u{BC0}\u{BB0}\u{BCD}"))) {
                goto lab123;
            }
            goto lab107;
        lab123:
            $this->cursor = $this->limit - $v_51;
            if (!($this->eq_s_b("\u{BC0}\u{BAF}\u{BB0}\u{BCD}"))) {
                goto lab104;
            }
        lab107:
            $this->bra = $this->cursor;
            $this->slice_from("\u{BCD}");
            $B_found_a_match = true;
            $this->cursor = $this->limit - $v_50;
            goto lab71;
        lab104:
            $this->cursor = $this->limit - $v_42;
            $v_53 = $this->limit - $this->cursor;
            $this->ket = $this->cursor;
            if (!($this->eq_s_b("\u{B95}\u{BC1}"))) {
                goto lab124;
            }
            goto lab125;
        lab124:
            if (!($this->eq_s_b("\u{BA4}\u{BC1}"))) {
                goto lab69;
            }
        lab125:
            $v_54 = $this->limit - $this->cursor;
            if (!($this->eq_s_b("\u{BCD}"))) {
                goto lab69;
            }
            $this->cursor = $this->limit - $v_54;
            $this->bra = $this->cursor;
            $this->slice_del();
            $B_found_a_match = true;
            $this->cursor = $this->limit - $v_53;
        lab71:
        lab69:
            $this->cursor = $this->limit - $v_41;
            $v_55 = $this->limit - $this->cursor;
            $this->ket = $this->cursor;
            if ($this->find_among_b(self::A_14) === 0) {
                goto lab126;
            }
            $this->bra = $this->cursor;
            $this->slice_del();
            $B_found_a_match = true;
        lab126:
            $this->cursor = $this->limit - $v_55;
            $this->cursor = $this->limit_backward;
            $this->r_fix_endings();
        lab68:
            continue;
        lab67:
            $this->cursor = $v_40;
            break;
        }
    lab66:
        $this->cursor = $v_39;
        return true;
    }
}
