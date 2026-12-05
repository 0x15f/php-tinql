<?php

namespace TinQL\Vendor\Snowball;
// Generated from english.sbl by Snowball 3.2.1 - https://snowballstem.org/

class SnowballEnglishStemmer extends SnowballStemmer
{
    private const A_0 = [
        ["arsen", -1, -1],
        ["commun", -1, -1],
        ["gener", -1, -1]
    ];

    private const A_1 = [
        ["'", -1, 1],
        ["'s'", 0, 1],
        ["'s", -1, 1]
    ];

    private const A_2 = [
        ["ied", -1, 2],
        ["s", -1, 3],
        ["ies", 1, 2],
        ["sses", 1, 1],
        ["ss", 1, -1],
        ["us", 1, -1]
    ];

    private const A_3 = [
        ["", -1, 3],
        ["bb", 0, 2],
        ["dd", 0, 2],
        ["ff", 0, 2],
        ["gg", 0, 2],
        ["bl", 0, 1],
        ["mm", 0, 2],
        ["nn", 0, 2],
        ["pp", 0, 2],
        ["rr", 0, 2],
        ["at", 0, 1],
        ["tt", 0, 2],
        ["iz", 0, 1]
    ];

    private const A_4 = [
        ["ed", -1, 2],
        ["eed", 0, 1],
        ["ing", -1, 2],
        ["edly", -1, 2],
        ["eedly", 3, 1],
        ["ingly", -1, 2]
    ];

    private const A_5 = [
        ["anci", -1, 3],
        ["enci", -1, 2],
        ["ogi", -1, 13],
        ["li", -1, 15],
        ["bli", 3, 12],
        ["abli", 4, 4],
        ["alli", 3, 8],
        ["fulli", 3, 9],
        ["lessli", 3, 14],
        ["ousli", 3, 10],
        ["entli", 3, 5],
        ["aliti", -1, 8],
        ["biliti", -1, 12],
        ["iviti", -1, 11],
        ["tional", -1, 1],
        ["ational", 14, 7],
        ["alism", -1, 8],
        ["ation", -1, 7],
        ["ization", 17, 6],
        ["izer", -1, 6],
        ["ator", -1, 7],
        ["iveness", -1, 11],
        ["fulness", -1, 9],
        ["ousness", -1, 10]
    ];

    private const A_6 = [
        ["icate", -1, 4],
        ["ative", -1, 6],
        ["alize", -1, 3],
        ["iciti", -1, 4],
        ["ical", -1, 4],
        ["tional", -1, 1],
        ["ational", 5, 2],
        ["ful", -1, 5],
        ["ness", -1, 5]
    ];

    private const A_7 = [
        ["ic", -1, 1],
        ["ance", -1, 1],
        ["ence", -1, 1],
        ["able", -1, 1],
        ["ible", -1, 1],
        ["ate", -1, 1],
        ["ive", -1, 1],
        ["ize", -1, 1],
        ["iti", -1, 1],
        ["al", -1, 1],
        ["ism", -1, 1],
        ["ion", -1, 2],
        ["er", -1, 1],
        ["ous", -1, 1],
        ["ant", -1, 1],
        ["ent", -1, 1],
        ["ment", 15, 1],
        ["ement", 16, 1]
    ];

    private const A_8 = [
        ["e", -1, 1],
        ["l", -1, 2]
    ];

    private const A_9 = [
        ["succeed", -1, -1],
        ["proceed", -1, -1],
        ["exceed", -1, -1],
        ["canning", -1, -1],
        ["inning", -1, -1],
        ["earring", -1, -1],
        ["herring", -1, -1],
        ["outing", -1, -1]
    ];

    private const A_10 = [
        ["andes", -1, -1],
        ["atlas", -1, -1],
        ["bias", -1, -1],
        ["cosmos", -1, -1],
        ["dying", -1, 3],
        ["early", -1, 9],
        ["gently", -1, 7],
        ["howe", -1, -1],
        ["idly", -1, 6],
        ["lying", -1, 4],
        ["news", -1, -1],
        ["only", -1, 10],
        ["singly", -1, 11],
        ["skies", -1, 2],
        ["skis", -1, 1],
        ["sky", -1, -1],
        ["tying", -1, 5],
        ["ugly", -1, 8]
    ];

    private const AS_10 = ["ski", "sky", "die", "lie", "tie", "idl", "gentl", "ugli", "earli", "onli", "singl"];

    private const G_v = ["a"=>true, "e"=>true, "i"=>true, "o"=>true, "u"=>true, "y"=>true];

    private const G_v_WXY = ["Y"=>true, "a"=>true, "e"=>true, "i"=>true, "o"=>true, "u"=>true, "w"=>true, "x"=>true, "y"=>true];

    private const G_valid_LI = ["c"=>true, "d"=>true, "e"=>true, "g"=>true, "h"=>true, "k"=>true, "m"=>true, "n"=>true, "r"=>true, "t"=>true];



    protected function r_shortv(): bool
    {
        $v_1 = $this->limit - $this->cursor;
        if (!($this->out_grouping_b(self::G_v_WXY))) {
            goto lab0;
        }
        if (!($this->in_grouping_b(self::G_v))) {
            goto lab0;
        }
        if (!($this->out_grouping_b(self::G_v))) {
            goto lab0;
        }
        goto lab1;
    lab0:
        $this->cursor = $this->limit - $v_1;
        if (!($this->out_grouping_b(self::G_v))) {
            return false;
        }
        if (!($this->in_grouping_b(self::G_v))) {
            return false;
        }
        if ($this->cursor > $this->limit_backward) {
            return false;
        }
    lab1:
        return true;
    }


    public function stem(): bool
    {
        $v_1 = $this->cursor;
        $this->bra = $this->cursor;
        $among_var = $this->find_among(self::A_10);
        if (0 === $among_var) {
            goto lab0;
        }
        $this->ket = $this->cursor;
        if ($this->cursor < $this->limit) {
            goto lab0;
        }
        if ($among_var > 0) {
            $this->slice_from(self::AS_10[$among_var - 1]);
        }
        goto lab1;
    lab0:
        $this->cursor = $v_1;
        if (!$this->hop(3)) {
            goto lab3;
        }
        goto lab2;
    lab3:
        goto lab1;
    lab2:
        $this->cursor = $v_1;
        $B_Y_found = false;
        $v_2 = $this->cursor;
        $this->bra = $this->cursor;
        if (!($this->eq_s("'"))) {
            goto lab5;
        }
        $this->ket = $this->cursor;
        $this->slice_del();
    lab5:
        $this->cursor = $v_2;
        $v_3 = $this->cursor;
        $this->bra = $this->cursor;
        if (!($this->eq_s("y"))) {
            goto lab6;
        }
        $this->ket = $this->cursor;
        $this->slice_from("Y");
        $B_Y_found = true;
    lab6:
        $this->cursor = $v_3;
        $v_4 = $this->cursor;
        while (true) {
            $v_5 = $this->cursor;
            while (true) {
                $v_6 = $this->cursor;
                if (!($this->in_grouping(self::G_v))) {
                    goto lab9;
                }
                $this->bra = $this->cursor;
                if (!($this->eq_s("y"))) {
                    goto lab9;
                }
                $this->ket = $this->cursor;
                $this->cursor = $v_6;
                break;
            lab9:
                $this->cursor = $v_6;
                if ($this->cursor >= $this->limit) {
                    goto lab8;
                }
                $this->inc_cursor();
            }
            $this->slice_from("Y");
            $B_Y_found = true;
            continue;
        lab8:
            $this->cursor = $v_5;
            break;
        }
    lab7:
        $this->cursor = $v_4;
    lab4:
        $I_p1 = $this->limit;
        $I_p2 = $this->limit;
        $v_7 = $this->cursor;
        $v_8 = $this->cursor;
        if ($this->find_among(self::A_0) === 0) {
            goto lab12;
        }
        goto lab13;
    lab12:
        $this->cursor = $v_8;
        if (!$this->go_out_grouping(self::G_v)) {
            goto lab11;
        }
        $this->inc_cursor();
        if (!$this->go_in_grouping(self::G_v)) {
            goto lab11;
        }
        $this->inc_cursor();
    lab13:
        $I_p1 = $this->cursor;
        if (!$this->go_out_grouping(self::G_v)) {
            goto lab11;
        }
        $this->inc_cursor();
        if (!$this->go_in_grouping(self::G_v)) {
            goto lab11;
        }
        $this->inc_cursor();
        $I_p2 = $this->cursor;
    lab11:
        $this->cursor = $v_7;
    lab10:
        $this->limit_backward = $this->cursor;
        $this->cursor = $this->limit;
        $v_9 = $this->limit - $this->cursor;
        $v_10 = $this->limit - $this->cursor;
        $this->ket = $this->cursor;
        if ($this->find_among_b(self::A_1) === 0) {
            $this->cursor = $this->limit - $v_10;
            goto lab15;
        }
        $this->bra = $this->cursor;
        $this->slice_del();
    lab15:
        $this->ket = $this->cursor;
        $among_var = $this->find_among_b(self::A_2);
        if (0 === $among_var) {
            goto lab14;
        }
        $this->bra = $this->cursor;
        switch ($among_var) {
            case 1:
                $this->slice_from("ss");
                break;
            case 2:
                $v_11 = $this->limit - $this->cursor;
                if (!$this->hop_back(2)) {
                    goto lab16;
                }
                $this->slice_from("i");
                goto lab17;
            lab16:
                $this->cursor = $this->limit - $v_11;
                $this->slice_from("ie");
            lab17:
                break;
            case 3:
                if ($this->cursor <= $this->limit_backward) {
                    goto lab14;
                }
                $this->dec_cursor();
                if (!$this->go_out_grouping_b(self::G_v)) {
                    goto lab14;
                }
                $this->dec_cursor();
                $this->slice_del();
                break;
        }
    lab14:
        $this->cursor = $this->limit - $v_9;
        $v_12 = $this->limit - $this->cursor;
        $this->ket = $this->cursor;
        if ($this->find_among_b(self::A_9) === 0) {
            goto lab18;
        }
        $this->bra = $this->cursor;
        if ($this->cursor > $this->limit_backward) {
            goto lab18;
        }
        goto lab19;
    lab18:
        $this->cursor = $this->limit - $v_12;
        $v_13 = $this->limit - $this->cursor;
        $this->ket = $this->cursor;
        $among_var = $this->find_among_b(self::A_4);
        if (0 === $among_var) {
            goto lab20;
        }
        $this->bra = $this->cursor;
        switch ($among_var) {
            case 1:
                if ($I_p1 > $this->cursor) {
                    goto lab20;
                }
                $this->slice_from("ee");
                break;
            case 2:
                $v_14 = $this->limit - $this->cursor;
                if (!$this->go_out_grouping_b(self::G_v)) {
                    goto lab20;
                }
                $this->dec_cursor();
                $this->cursor = $this->limit - $v_14;
                $this->slice_del();
                $v_15 = $this->limit - $this->cursor;
                $among_var = $this->find_among_b(self::A_3);
                $this->cursor = $this->limit - $v_15;
                switch ($among_var) {
                    case 1:
                        $c = $this->cursor;
                        $this->insert($c, $c, "e");
                        $this->cursor = $c;
                        break;
                    case 2:
                        $this->ket = $this->cursor;
                        if ($this->cursor <= $this->limit_backward) {
                            goto lab20;
                        }
                        $this->dec_cursor();
                        $this->bra = $this->cursor;
                        $this->slice_del();
                        break;
                    case 3:
                        if ($this->cursor !== $I_p1) {
                            goto lab20;
                        }
                        $v_16 = $this->limit - $this->cursor;
                        if (!$this->r_shortv()) {
                            goto lab20;
                        }
                        $this->cursor = $this->limit - $v_16;
                        $c = $this->cursor;
                        $this->insert($c, $c, "e");
                        $this->cursor = $c;
                        break;
                }
                break;
        }
    lab20:
        $this->cursor = $this->limit - $v_13;
        $v_17 = $this->limit - $this->cursor;
        $this->ket = $this->cursor;
        if (!($this->eq_s_b("y"))) {
            goto lab22;
        }
        goto lab23;
    lab22:
        if (!($this->eq_s_b("Y"))) {
            goto lab21;
        }
    lab23:
        $this->bra = $this->cursor;
        if (!($this->out_grouping_b(self::G_v))) {
            goto lab21;
        }
        if ($this->cursor <= $this->limit_backward) {
            goto lab21;
        }
        $this->slice_from("i");
    lab21:
        $this->cursor = $this->limit - $v_17;
        $v_18 = $this->limit - $this->cursor;
        $this->ket = $this->cursor;
        $among_var = $this->find_among_b(self::A_5);
        if (0 === $among_var) {
            goto lab24;
        }
        $this->bra = $this->cursor;
        if ($I_p1 > $this->cursor) {
            goto lab24;
        }
        switch ($among_var) {
            case 1:
                $this->slice_from("tion");
                break;
            case 2:
                $this->slice_from("ence");
                break;
            case 3:
                $this->slice_from("ance");
                break;
            case 4:
                $this->slice_from("able");
                break;
            case 5:
                $this->slice_from("ent");
                break;
            case 6:
                $this->slice_from("ize");
                break;
            case 7:
                $this->slice_from("ate");
                break;
            case 8:
                $this->slice_from("al");
                break;
            case 9:
                $this->slice_from("ful");
                break;
            case 10:
                $this->slice_from("ous");
                break;
            case 11:
                $this->slice_from("ive");
                break;
            case 12:
                $this->slice_from("ble");
                break;
            case 13:
                if (!($this->eq_s_b("l"))) {
                    goto lab24;
                }
                $this->slice_from("og");
                break;
            case 14:
                $this->slice_from("less");
                break;
            case 15:
                if (!($this->in_grouping_b(self::G_valid_LI))) {
                    goto lab24;
                }
                $this->slice_del();
                break;
        }
    lab24:
        $this->cursor = $this->limit - $v_18;
        $v_19 = $this->limit - $this->cursor;
        $this->ket = $this->cursor;
        $among_var = $this->find_among_b(self::A_6);
        if (0 === $among_var) {
            goto lab25;
        }
        $this->bra = $this->cursor;
        if ($I_p1 > $this->cursor) {
            goto lab25;
        }
        switch ($among_var) {
            case 1:
                $this->slice_from("tion");
                break;
            case 2:
                $this->slice_from("ate");
                break;
            case 3:
                $this->slice_from("al");
                break;
            case 4:
                $this->slice_from("ic");
                break;
            case 5:
                $this->slice_del();
                break;
            case 6:
                if ($I_p2 > $this->cursor) {
                    goto lab25;
                }
                $this->slice_del();
                break;
        }
    lab25:
        $this->cursor = $this->limit - $v_19;
        $v_20 = $this->limit - $this->cursor;
        $this->ket = $this->cursor;
        $among_var = $this->find_among_b(self::A_7);
        if (0 === $among_var) {
            goto lab26;
        }
        $this->bra = $this->cursor;
        if ($I_p2 > $this->cursor) {
            goto lab26;
        }
        switch ($among_var) {
            case 1:
                $this->slice_del();
                break;
            case 2:
                if (!($this->eq_s_b("s"))) {
                    goto lab27;
                }
                goto lab28;
            lab27:
                if (!($this->eq_s_b("t"))) {
                    goto lab26;
                }
            lab28:
                $this->slice_del();
                break;
        }
    lab26:
        $this->cursor = $this->limit - $v_20;
        $v_21 = $this->limit - $this->cursor;
        $this->ket = $this->cursor;
        $among_var = $this->find_among_b(self::A_8);
        if (0 === $among_var) {
            goto lab29;
        }
        $this->bra = $this->cursor;
        switch ($among_var) {
            case 1:
                if ($I_p2 > $this->cursor) {
                    goto lab30;
                }
                goto lab31;
            lab30:
                if ($I_p1 > $this->cursor) {
                    goto lab29;
                }
                $v_22 = $this->limit - $this->cursor;
                if (!$this->r_shortv()) {
                    goto lab32;
                }
                goto lab29;
            lab32:
                $this->cursor = $this->limit - $v_22;
            lab31:
                $this->slice_del();
                break;
            case 2:
                if ($I_p2 > $this->cursor) {
                    goto lab29;
                }
                if (!($this->eq_s_b("l"))) {
                    goto lab29;
                }
                $this->slice_del();
                break;
        }
    lab29:
        $this->cursor = $this->limit - $v_21;
    lab19:
        $this->cursor = $this->limit_backward;
        $v_23 = $this->cursor;
        if (!$B_Y_found) {
            goto lab33;
        }
        while (true) {
            $v_24 = $this->cursor;
            while (true) {
                $v_25 = $this->cursor;
                $this->bra = $this->cursor;
                if (!($this->eq_s("Y"))) {
                    goto lab35;
                }
                $this->ket = $this->cursor;
                $this->cursor = $v_25;
                break;
            lab35:
                $this->cursor = $v_25;
                if ($this->cursor >= $this->limit) {
                    goto lab34;
                }
                $this->inc_cursor();
            }
            $this->slice_from("y");
            continue;
        lab34:
            $this->cursor = $v_24;
            break;
        }
    lab33:
        $this->cursor = $v_23;
    lab1:
        return true;
    }
}
