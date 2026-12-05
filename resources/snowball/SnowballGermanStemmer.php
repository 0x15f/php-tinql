<?php

namespace TinQL\Vendor\Snowball;
// Generated from german.sbl by Snowball 3.2.1 - https://snowballstem.org/

class SnowballGermanStemmer extends SnowballStemmer
{
    private const A_0 = [
        ["", -1, 5],
        ["U", 0, 2],
        ["Y", 0, 1],
        ["\u{E4}", 0, 3],
        ["\u{F6}", 0, 4],
        ["\u{FC}", 0, 2]
    ];

    private const A_1 = [
        ["e", -1, 2],
        ["em", -1, 1],
        ["en", -1, 2],
        ["ern", -1, 1],
        ["er", -1, 1],
        ["s", -1, 3],
        ["es", 5, 2]
    ];

    private const A_2 = [
        ["en", -1, 1],
        ["er", -1, 1],
        ["st", -1, 2],
        ["est", 2, 1]
    ];

    private const A_3 = [
        ["ig", -1, 1],
        ["lich", -1, 1]
    ];

    private const A_4 = [
        ["end", -1, 1],
        ["ig", -1, 2],
        ["ung", -1, 1],
        ["lich", -1, 3],
        ["isch", -1, 2],
        ["ik", -1, 2],
        ["heit", -1, 3],
        ["keit", -1, 4]
    ];

    private const G_v = ["a"=>true, "e"=>true, "i"=>true, "o"=>true, "u"=>true, "y"=>true, "\u{E4}"=>true, "\u{F6}"=>true, "\u{FC}"=>true];

    private const G_s_ending = ["b"=>true, "d"=>true, "f"=>true, "g"=>true, "h"=>true, "k"=>true, "l"=>true, "m"=>true, "n"=>true, "r"=>true, "t"=>true];

    private const G_st_ending = ["b"=>true, "d"=>true, "f"=>true, "g"=>true, "h"=>true, "k"=>true, "l"=>true, "m"=>true, "n"=>true, "t"=>true];



    public function stem(): bool
    {
        $v_1 = $this->cursor;
        $v_2 = $this->cursor;
        while (true) {
            $v_3 = $this->cursor;
            $v_4 = $this->cursor;
            $this->bra = $this->cursor;
            if (!($this->eq_s("\u{DF}"))) {
                goto lab2;
            }
            $this->ket = $this->cursor;
            $this->slice_from("ss");
            goto lab3;
        lab2:
            $this->cursor = $v_4;
            if ($this->cursor >= $this->limit) {
                goto lab1;
            }
            $this->inc_cursor();
        lab3:
            continue;
        lab1:
            $this->cursor = $v_3;
            break;
        }
        $this->cursor = $v_2;
        while (true) {
            $v_5 = $this->cursor;
            while (true) {
                $v_6 = $this->cursor;
                if (!($this->in_grouping(self::G_v))) {
                    goto lab5;
                }
                $this->bra = $this->cursor;
                $v_7 = $this->cursor;
                if (!($this->eq_s("u"))) {
                    goto lab6;
                }
                $this->ket = $this->cursor;
                if (!($this->in_grouping(self::G_v))) {
                    goto lab6;
                }
                $this->slice_from("U");
                goto lab7;
            lab6:
                $this->cursor = $v_7;
                if (!($this->eq_s("y"))) {
                    goto lab5;
                }
                $this->ket = $this->cursor;
                if (!($this->in_grouping(self::G_v))) {
                    goto lab5;
                }
                $this->slice_from("Y");
            lab7:
                $this->cursor = $v_6;
                break;
            lab5:
                $this->cursor = $v_6;
                if ($this->cursor >= $this->limit) {
                    goto lab4;
                }
                $this->inc_cursor();
            }
            continue;
        lab4:
            $this->cursor = $v_5;
            break;
        }
    lab0:
        $this->cursor = $v_1;
        $v_8 = $this->cursor;
        $I_p1 = $this->limit;
        $I_p2 = $this->limit;
        $v_9 = $this->cursor;
        if (!$this->hop(3)) {
            goto lab8;
        }
        $I_x = $this->cursor;
        $this->cursor = $v_9;
        if (!$this->go_out_grouping(self::G_v)) {
            goto lab8;
        }
        $this->inc_cursor();
        if (!$this->go_in_grouping(self::G_v)) {
            goto lab8;
        }
        $this->inc_cursor();
        $I_p1 = $this->cursor;
        if ($I_p1 >= $I_x) {
            goto lab9;
        }
        $I_p1 = $I_x;
    lab9:
        if (!$this->go_out_grouping(self::G_v)) {
            goto lab8;
        }
        $this->inc_cursor();
        if (!$this->go_in_grouping(self::G_v)) {
            goto lab8;
        }
        $this->inc_cursor();
        $I_p2 = $this->cursor;
    lab8:
        $this->cursor = $v_8;
        $this->limit_backward = $this->cursor;
        $this->cursor = $this->limit;
        $v_10 = $this->limit - $this->cursor;
        $this->ket = $this->cursor;
        $among_var = $this->find_among_b(self::A_1);
        if (0 === $among_var) {
            goto lab11;
        }
        $this->bra = $this->cursor;
        if ($I_p1 > $this->cursor) {
            goto lab11;
        }
        switch ($among_var) {
            case 1:
                $this->slice_del();
                break;
            case 2:
                $this->slice_del();
                $v_11 = $this->limit - $this->cursor;
                $this->ket = $this->cursor;
                if (!($this->eq_s_b("s"))) {
                    $this->cursor = $this->limit - $v_11;
                    goto lab12;
                }
                $this->bra = $this->cursor;
                if (!($this->eq_s_b("nis"))) {
                    $this->cursor = $this->limit - $v_11;
                    goto lab12;
                }
                $this->slice_del();
            lab12:
                break;
            case 3:
                if (!($this->in_grouping_b(self::G_s_ending))) {
                    goto lab11;
                }
                $this->slice_del();
                break;
        }
    lab11:
        $this->cursor = $this->limit - $v_10;
        $v_12 = $this->limit - $this->cursor;
        $this->ket = $this->cursor;
        $among_var = $this->find_among_b(self::A_2);
        if (0 === $among_var) {
            goto lab13;
        }
        $this->bra = $this->cursor;
        if ($I_p1 > $this->cursor) {
            goto lab13;
        }
        switch ($among_var) {
            case 1:
                $this->slice_del();
                break;
            case 2:
                if (!($this->in_grouping_b(self::G_st_ending))) {
                    goto lab13;
                }
                if (!$this->hop_back(3)) {
                    goto lab13;
                }
                $this->slice_del();
                break;
        }
    lab13:
        $this->cursor = $this->limit - $v_12;
        $v_13 = $this->limit - $this->cursor;
        $this->ket = $this->cursor;
        $among_var = $this->find_among_b(self::A_4);
        if (0 === $among_var) {
            goto lab14;
        }
        $this->bra = $this->cursor;
        if ($I_p2 > $this->cursor) {
            goto lab14;
        }
        switch ($among_var) {
            case 1:
                $this->slice_del();
                $v_14 = $this->limit - $this->cursor;
                $this->ket = $this->cursor;
                if (!($this->eq_s_b("ig"))) {
                    $this->cursor = $this->limit - $v_14;
                    goto lab15;
                }
                $this->bra = $this->cursor;
                if (!($this->eq_s_b("e"))) {
                    goto lab16;
                }
                $this->cursor = $this->limit - $v_14;
                goto lab15;
            lab16:
                if ($I_p2 > $this->cursor) {
                    $this->cursor = $this->limit - $v_14;
                    goto lab15;
                }
                $this->slice_del();
            lab15:
                break;
            case 2:
                if (!($this->eq_s_b("e"))) {
                    goto lab17;
                }
                goto lab14;
            lab17:
                $this->slice_del();
                break;
            case 3:
                $this->slice_del();
                $v_15 = $this->limit - $this->cursor;
                $this->ket = $this->cursor;
                if (!($this->eq_s_b("er"))) {
                    goto lab19;
                }
                goto lab20;
            lab19:
                if (!($this->eq_s_b("en"))) {
                    $this->cursor = $this->limit - $v_15;
                    goto lab18;
                }
            lab20:
                $this->bra = $this->cursor;
                if ($I_p1 > $this->cursor) {
                    $this->cursor = $this->limit - $v_15;
                    goto lab18;
                }
                $this->slice_del();
            lab18:
                break;
            case 4:
                $this->slice_del();
                $v_16 = $this->limit - $this->cursor;
                $this->ket = $this->cursor;
                if ($this->find_among_b(self::A_3) === 0) {
                    $this->cursor = $this->limit - $v_16;
                    goto lab21;
                }
                $this->bra = $this->cursor;
                if ($I_p2 > $this->cursor) {
                    $this->cursor = $this->limit - $v_16;
                    goto lab21;
                }
                $this->slice_del();
            lab21:
                break;
        }
    lab14:
        $this->cursor = $this->limit - $v_13;
    lab10:
        $this->cursor = $this->limit_backward;
        $v_17 = $this->cursor;
        while (true) {
            $v_18 = $this->cursor;
            $this->bra = $this->cursor;
            $among_var = $this->find_among(self::A_0);
            $this->ket = $this->cursor;
            switch ($among_var) {
                case 1:
                    $this->slice_from("y");
                    break;
                case 2:
                    $this->slice_from("u");
                    break;
                case 3:
                    $this->slice_from("a");
                    break;
                case 4:
                    $this->slice_from("o");
                    break;
                case 5:
                    if ($this->cursor >= $this->limit) {
                        goto lab23;
                    }
                    $this->inc_cursor();
                    break;
            }
            continue;
        lab23:
            $this->cursor = $v_18;
            break;
        }
    lab22:
        $this->cursor = $v_17;
        return true;
    }
}
