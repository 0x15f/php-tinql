<?php

namespace TinQL\Vendor\Snowball;
// Generated from french.sbl by Snowball 3.2.1 - https://snowballstem.org/

class SnowballFrenchStemmer extends SnowballStemmer
{
    private const A_0 = [
        ["col", -1, -1],
        ["par", -1, -1],
        ["tap", -1, -1]
    ];

    private const A_1 = [
        ["", -1, 4],
        ["I", 0, 1],
        ["U", 0, 2],
        ["Y", 0, 3]
    ];

    private const A_2 = [
        ["iqU", -1, 3],
        ["abl", -1, 3],
        ["I\u{E8}r", -1, 4],
        ["i\u{E8}r", -1, 4],
        ["eus", -1, 2],
        ["iv", -1, 1]
    ];

    private const A_3 = [
        ["ic", -1, 2],
        ["abil", -1, 1],
        ["iv", -1, 3]
    ];

    private const A_4 = [
        ["iqUe", -1, 1],
        ["atrice", -1, 2],
        ["ance", -1, 1],
        ["ence", -1, 5],
        ["logie", -1, 3],
        ["able", -1, 1],
        ["isme", -1, 1],
        ["euse", -1, 11],
        ["iste", -1, 1],
        ["ive", -1, 8],
        ["if", -1, 8],
        ["usion", -1, 4],
        ["ation", -1, 2],
        ["ution", -1, 4],
        ["ateur", -1, 2],
        ["iqUes", -1, 1],
        ["atrices", -1, 2],
        ["ances", -1, 1],
        ["ences", -1, 5],
        ["logies", -1, 3],
        ["ables", -1, 1],
        ["ismes", -1, 1],
        ["euses", -1, 11],
        ["istes", -1, 1],
        ["ives", -1, 8],
        ["ifs", -1, 8],
        ["usions", -1, 4],
        ["ations", -1, 2],
        ["utions", -1, 4],
        ["ateurs", -1, 2],
        ["ments", -1, 15],
        ["ements", 30, 6],
        ["issements", 31, 12],
        ["it\u{E9}s", -1, 7],
        ["ment", -1, 15],
        ["ement", 34, 6],
        ["issement", 35, 12],
        ["amment", 34, 13],
        ["emment", 34, 14],
        ["aux", -1, 10],
        ["eaux", 39, 9],
        ["eux", -1, 1],
        ["it\u{E9}", -1, 7]
    ];

    private const A_5 = [
        ["ira", -1, 1],
        ["ie", -1, 1],
        ["isse", -1, 1],
        ["issante", -1, 1],
        ["i", -1, 1],
        ["irai", 4, 1],
        ["ir", -1, 1],
        ["iras", -1, 1],
        ["ies", -1, 1],
        ["\u{EE}mes", -1, 1],
        ["isses", -1, 1],
        ["issantes", -1, 1],
        ["\u{EE}tes", -1, 1],
        ["is", -1, 1],
        ["irais", 13, 1],
        ["issais", 13, 1],
        ["irions", -1, 1],
        ["issions", -1, 1],
        ["irons", -1, 1],
        ["issons", -1, 1],
        ["issants", -1, 1],
        ["it", -1, 1],
        ["irait", 21, 1],
        ["issait", 21, 1],
        ["issant", -1, 1],
        ["iraIent", -1, 1],
        ["issaIent", -1, 1],
        ["irent", -1, 1],
        ["issent", -1, 1],
        ["iront", -1, 1],
        ["\u{EE}t", -1, 1],
        ["iriez", -1, 1],
        ["issiez", -1, 1],
        ["irez", -1, 1],
        ["issez", -1, 1]
    ];

    private const A_6 = [
        ["a", -1, 3],
        ["era", 0, 2],
        ["asse", -1, 3],
        ["ante", -1, 3],
        ["\u{E9}e", -1, 2],
        ["ai", -1, 3],
        ["erai", 5, 2],
        ["er", -1, 2],
        ["as", -1, 3],
        ["eras", 8, 2],
        ["\u{E2}mes", -1, 3],
        ["asses", -1, 3],
        ["antes", -1, 3],
        ["\u{E2}tes", -1, 3],
        ["\u{E9}es", -1, 2],
        ["ais", -1, 3],
        ["erais", 15, 2],
        ["ions", -1, 1],
        ["erions", 17, 2],
        ["assions", 17, 3],
        ["erons", -1, 2],
        ["ants", -1, 3],
        ["\u{E9}s", -1, 2],
        ["ait", -1, 3],
        ["erait", 23, 2],
        ["ant", -1, 3],
        ["aIent", -1, 3],
        ["eraIent", 26, 2],
        ["\u{E8}rent", -1, 2],
        ["assent", -1, 3],
        ["eront", -1, 2],
        ["\u{E2}t", -1, 3],
        ["ez", -1, 2],
        ["iez", 32, 2],
        ["eriez", 33, 2],
        ["assiez", 33, 3],
        ["erez", 32, 2],
        ["\u{E9}", -1, 2]
    ];

    private const A_7 = [
        ["e", -1, 3],
        ["I\u{E8}re", 0, 2],
        ["i\u{E8}re", 0, 2],
        ["ion", -1, 1],
        ["Ier", -1, 2],
        ["ier", -1, 2],
        ["\u{EB}", -1, 4]
    ];

    private const A_8 = [
        ["ell", -1, -1],
        ["eill", -1, -1],
        ["enn", -1, -1],
        ["onn", -1, -1],
        ["ett", -1, -1]
    ];

    private const G_v = ["a"=>true, "e"=>true, "i"=>true, "o"=>true, "u"=>true, "y"=>true, "\u{E0}"=>true, "\u{E2}"=>true, "\u{E8}"=>true, "\u{E9}"=>true, "\u{EA}"=>true, "\u{EB}"=>true, "\u{EE}"=>true, "\u{EF}"=>true, "\u{F4}"=>true, "\u{F9}"=>true, "\u{FB}"=>true];

    private const G_keep_with_s = ["a"=>true, "i"=>true, "o"=>true, "s"=>true, "u"=>true, "\u{E8}"=>true];



    public function stem(): bool
    {
        $v_1 = $this->cursor;
        while (true) {
            $v_2 = $this->cursor;
            while (true) {
                $v_3 = $this->cursor;
                $v_4 = $this->cursor;
                if (!($this->in_grouping(self::G_v))) {
                    goto lab3;
                }
                $this->bra = $this->cursor;
                $v_5 = $this->cursor;
                if (!($this->eq_s("u"))) {
                    goto lab4;
                }
                $this->ket = $this->cursor;
                if (!($this->in_grouping(self::G_v))) {
                    goto lab4;
                }
                $this->slice_from("U");
                goto lab5;
            lab4:
                $this->cursor = $v_5;
                if (!($this->eq_s("i"))) {
                    goto lab6;
                }
                $this->ket = $this->cursor;
                if (!($this->in_grouping(self::G_v))) {
                    goto lab6;
                }
                $this->slice_from("I");
                goto lab5;
            lab6:
                $this->cursor = $v_5;
                if (!($this->eq_s("y"))) {
                    goto lab3;
                }
                $this->ket = $this->cursor;
                $this->slice_from("Y");
            lab5:
                goto lab7;
            lab3:
                $this->cursor = $v_4;
                $this->bra = $this->cursor;
                if (!($this->eq_s("y"))) {
                    goto lab8;
                }
                $this->ket = $this->cursor;
                if (!($this->in_grouping(self::G_v))) {
                    goto lab8;
                }
                $this->slice_from("Y");
                goto lab7;
            lab8:
                $this->cursor = $v_4;
                if (!($this->eq_s("q"))) {
                    goto lab2;
                }
                $this->bra = $this->cursor;
                if (!($this->eq_s("u"))) {
                    goto lab2;
                }
                $this->ket = $this->cursor;
                $this->slice_from("U");
            lab7:
                $this->cursor = $v_3;
                break;
            lab2:
                $this->cursor = $v_3;
                if ($this->cursor >= $this->limit) {
                    goto lab1;
                }
                $this->inc_cursor();
            }
            continue;
        lab1:
            $this->cursor = $v_2;
            break;
        }
    lab0:
        $this->cursor = $v_1;
        $I_pV = $this->limit;
        $I_p1 = $this->limit;
        $I_p2 = $this->limit;
        $v_6 = $this->cursor;
        $v_7 = $this->cursor;
        if (!($this->in_grouping(self::G_v))) {
            goto lab11;
        }
        if (!($this->in_grouping(self::G_v))) {
            goto lab11;
        }
        if ($this->cursor >= $this->limit) {
            goto lab11;
        }
        $this->inc_cursor();
        goto lab12;
    lab11:
        $this->cursor = $v_7;
        if ($this->find_among(self::A_0) === 0) {
            goto lab13;
        }
        goto lab12;
    lab13:
        $this->cursor = $v_7;
        if ($this->cursor >= $this->limit) {
            goto lab10;
        }
        $this->inc_cursor();
        if (!$this->go_out_grouping(self::G_v)) {
            goto lab10;
        }
        $this->inc_cursor();
    lab12:
        $I_pV = $this->cursor;
    lab10:
        $this->cursor = $v_6;
        $v_8 = $this->cursor;
        if (!$this->go_out_grouping(self::G_v)) {
            goto lab14;
        }
        $this->inc_cursor();
        if (!$this->go_in_grouping(self::G_v)) {
            goto lab14;
        }
        $this->inc_cursor();
        $I_p1 = $this->cursor;
        if (!$this->go_out_grouping(self::G_v)) {
            goto lab14;
        }
        $this->inc_cursor();
        if (!$this->go_in_grouping(self::G_v)) {
            goto lab14;
        }
        $this->inc_cursor();
        $I_p2 = $this->cursor;
    lab14:
        $this->cursor = $v_8;
    lab9:
        $this->limit_backward = $this->cursor;
        $this->cursor = $this->limit;
        $v_9 = $this->limit - $this->cursor;
        $v_10 = $this->limit - $this->cursor;
        $v_11 = $this->limit - $this->cursor;
        $v_12 = $this->limit - $this->cursor;
        $this->ket = $this->cursor;
        $among_var = $this->find_among_b(self::A_4);
        if (0 === $among_var) {
            goto lab17;
        }
        $this->bra = $this->cursor;
        switch ($among_var) {
            case 1:
                if ($I_p2 > $this->cursor) {
                    goto lab17;
                }
                $this->slice_del();
                break;
            case 2:
                if ($I_p2 > $this->cursor) {
                    goto lab17;
                }
                $this->slice_del();
                $v_13 = $this->limit - $this->cursor;
                $this->ket = $this->cursor;
                if (!($this->eq_s_b("ic"))) {
                    $this->cursor = $this->limit - $v_13;
                    goto lab18;
                }
                $this->bra = $this->cursor;
                $v_14 = $this->limit - $this->cursor;
                if ($I_p2 > $this->cursor) {
                    goto lab19;
                }
                $this->slice_del();
                goto lab20;
            lab19:
                $this->cursor = $this->limit - $v_14;
                $this->slice_from("iqU");
            lab20:
            lab18:
                break;
            case 3:
                if ($I_p2 > $this->cursor) {
                    goto lab17;
                }
                $this->slice_from("log");
                break;
            case 4:
                if ($I_p2 > $this->cursor) {
                    goto lab17;
                }
                $this->slice_from("u");
                break;
            case 5:
                if ($I_p2 > $this->cursor) {
                    goto lab17;
                }
                $this->slice_from("ent");
                break;
            case 6:
                if ($I_pV > $this->cursor) {
                    goto lab17;
                }
                $this->slice_del();
                $v_15 = $this->limit - $this->cursor;
                $this->ket = $this->cursor;
                $among_var = $this->find_among_b(self::A_2);
                if (0 === $among_var) {
                    $this->cursor = $this->limit - $v_15;
                    goto lab21;
                }
                $this->bra = $this->cursor;
                switch ($among_var) {
                    case 1:
                        if ($I_p2 > $this->cursor) {
                            $this->cursor = $this->limit - $v_15;
                            goto lab21;
                        }
                        $this->slice_del();
                        $this->ket = $this->cursor;
                        if (!($this->eq_s_b("at"))) {
                            $this->cursor = $this->limit - $v_15;
                            goto lab21;
                        }
                        $this->bra = $this->cursor;
                        if ($I_p2 > $this->cursor) {
                            $this->cursor = $this->limit - $v_15;
                            goto lab21;
                        }
                        $this->slice_del();
                        break;
                    case 2:
                        $v_16 = $this->limit - $this->cursor;
                        if ($I_p2 > $this->cursor) {
                            goto lab22;
                        }
                        $this->slice_del();
                        goto lab23;
                    lab22:
                        $this->cursor = $this->limit - $v_16;
                        if ($I_p1 > $this->cursor) {
                            $this->cursor = $this->limit - $v_15;
                            goto lab21;
                        }
                        $this->slice_from("eux");
                    lab23:
                        break;
                    case 3:
                        if ($I_p2 > $this->cursor) {
                            $this->cursor = $this->limit - $v_15;
                            goto lab21;
                        }
                        $this->slice_del();
                        break;
                    case 4:
                        if ($I_pV > $this->cursor) {
                            $this->cursor = $this->limit - $v_15;
                            goto lab21;
                        }
                        $this->slice_from("i");
                        break;
                }
            lab21:
                break;
            case 7:
                if ($I_p2 > $this->cursor) {
                    goto lab17;
                }
                $this->slice_del();
                $v_17 = $this->limit - $this->cursor;
                $this->ket = $this->cursor;
                $among_var = $this->find_among_b(self::A_3);
                if (0 === $among_var) {
                    $this->cursor = $this->limit - $v_17;
                    goto lab24;
                }
                $this->bra = $this->cursor;
                switch ($among_var) {
                    case 1:
                        $v_18 = $this->limit - $this->cursor;
                        if ($I_p2 > $this->cursor) {
                            goto lab25;
                        }
                        $this->slice_del();
                        goto lab26;
                    lab25:
                        $this->cursor = $this->limit - $v_18;
                        $this->slice_from("abl");
                    lab26:
                        break;
                    case 2:
                        $v_19 = $this->limit - $this->cursor;
                        if ($I_p2 > $this->cursor) {
                            goto lab27;
                        }
                        $this->slice_del();
                        goto lab28;
                    lab27:
                        $this->cursor = $this->limit - $v_19;
                        $this->slice_from("iqU");
                    lab28:
                        break;
                    case 3:
                        if ($I_p2 > $this->cursor) {
                            $this->cursor = $this->limit - $v_17;
                            goto lab24;
                        }
                        $this->slice_del();
                        break;
                }
            lab24:
                break;
            case 8:
                if ($I_p2 > $this->cursor) {
                    goto lab17;
                }
                $this->slice_del();
                $v_20 = $this->limit - $this->cursor;
                $this->ket = $this->cursor;
                if (!($this->eq_s_b("at"))) {
                    $this->cursor = $this->limit - $v_20;
                    goto lab29;
                }
                $this->bra = $this->cursor;
                if ($I_p2 > $this->cursor) {
                    $this->cursor = $this->limit - $v_20;
                    goto lab29;
                }
                $this->slice_del();
                $this->ket = $this->cursor;
                if (!($this->eq_s_b("ic"))) {
                    $this->cursor = $this->limit - $v_20;
                    goto lab29;
                }
                $this->bra = $this->cursor;
                $v_21 = $this->limit - $this->cursor;
                if ($I_p2 > $this->cursor) {
                    goto lab30;
                }
                $this->slice_del();
                goto lab31;
            lab30:
                $this->cursor = $this->limit - $v_21;
                $this->slice_from("iqU");
            lab31:
            lab29:
                break;
            case 9:
                $this->slice_from("eau");
                break;
            case 10:
                if ($I_p1 > $this->cursor) {
                    goto lab17;
                }
                $this->slice_from("al");
                break;
            case 11:
                $v_22 = $this->limit - $this->cursor;
                if ($I_p2 > $this->cursor) {
                    goto lab32;
                }
                $this->slice_del();
                goto lab33;
            lab32:
                $this->cursor = $this->limit - $v_22;
                if ($I_p1 > $this->cursor) {
                    goto lab17;
                }
                $this->slice_from("eux");
            lab33:
                break;
            case 12:
                if ($I_p1 > $this->cursor) {
                    goto lab17;
                }
                if (!($this->out_grouping_b(self::G_v))) {
                    goto lab17;
                }
                $this->slice_del();
                break;
            case 13:
                if ($I_pV > $this->cursor) {
                    goto lab17;
                }
                $this->slice_from("ant");
                goto lab17;
            case 14:
                if ($I_pV > $this->cursor) {
                    goto lab17;
                }
                $this->slice_from("ent");
                goto lab17;
            case 15:
                $v_23 = $this->limit - $this->cursor;
                if (!($this->in_grouping_b(self::G_v))) {
                    goto lab17;
                }
                if ($I_pV > $this->cursor) {
                    goto lab17;
                }
                $this->cursor = $this->limit - $v_23;
                $this->slice_del();
                goto lab17;
        }
        goto lab34;
    lab17:
        $this->cursor = $this->limit - $v_12;
        if ($this->cursor < $I_pV) {
            goto lab35;
        }
        $v_24 = $this->limit_backward;
        $this->limit_backward = $I_pV;
        $this->ket = $this->cursor;
        if ($this->find_among_b(self::A_5) === 0) {
            $this->limit_backward = $v_24;
            goto lab35;
        }
        $this->bra = $this->cursor;
        if (!($this->out_grouping_b(self::G_v))) {
            $this->limit_backward = $v_24;
            goto lab35;
        }
        $this->slice_del();
        $this->limit_backward = $v_24;
        goto lab34;
    lab35:
        $this->cursor = $this->limit - $v_12;
        if ($this->cursor < $I_pV) {
            goto lab16;
        }
        $v_25 = $this->limit_backward;
        $this->limit_backward = $I_pV;
        $this->ket = $this->cursor;
        $among_var = $this->find_among_b(self::A_6);
        if (0 === $among_var) {
            $this->limit_backward = $v_25;
            goto lab16;
        }
        $this->bra = $this->cursor;
        switch ($among_var) {
            case 1:
                if ($I_p2 > $this->cursor) {
                    $this->limit_backward = $v_25;
                    goto lab16;
                }
                $this->slice_del();
                break;
            case 2:
                $this->slice_del();
                break;
            case 3:
                $this->slice_del();
                $v_26 = $this->limit - $this->cursor;
                $this->ket = $this->cursor;
                if (!($this->eq_s_b("e"))) {
                    $this->cursor = $this->limit - $v_26;
                    goto lab36;
                }
                $this->bra = $this->cursor;
                $this->slice_del();
            lab36:
                break;
        }
        $this->limit_backward = $v_25;
    lab34:
        $this->cursor = $this->limit - $v_11;
        $v_27 = $this->limit - $this->cursor;
        $this->ket = $this->cursor;
        $v_28 = $this->limit - $this->cursor;
        if (!($this->eq_s_b("Y"))) {
            goto lab38;
        }
        $this->bra = $this->cursor;
        $this->slice_from("i");
        goto lab39;
    lab38:
        $this->cursor = $this->limit - $v_28;
        if (!($this->eq_s_b("\u{E7}"))) {
            $this->cursor = $this->limit - $v_27;
            goto lab37;
        }
        $this->bra = $this->cursor;
        $this->slice_from("c");
    lab39:
    lab37:
        goto lab40;
    lab16:
        $this->cursor = $this->limit - $v_10;
        $v_29 = $this->limit - $this->cursor;
        $this->ket = $this->cursor;
        if (!($this->eq_s_b("s"))) {
            $this->cursor = $this->limit - $v_29;
            goto lab41;
        }
        $this->bra = $this->cursor;
        $v_30 = $this->limit - $this->cursor;
        if (!($this->out_grouping_b(self::G_keep_with_s))) {
            $this->cursor = $this->limit - $v_29;
            goto lab41;
        }
        $this->cursor = $this->limit - $v_30;
        $this->slice_del();
    lab41:
        if ($this->cursor < $I_pV) {
            goto lab15;
        }
        $v_31 = $this->limit_backward;
        $this->limit_backward = $I_pV;
        $this->ket = $this->cursor;
        $among_var = $this->find_among_b(self::A_7);
        if (0 === $among_var) {
            $this->limit_backward = $v_31;
            goto lab15;
        }
        $this->bra = $this->cursor;
        switch ($among_var) {
            case 1:
                if ($I_p2 > $this->cursor) {
                    $this->limit_backward = $v_31;
                    goto lab15;
                }
                if (!($this->eq_s_b("s"))) {
                    goto lab42;
                }
                goto lab43;
            lab42:
                if (!($this->eq_s_b("t"))) {
                    $this->limit_backward = $v_31;
                    goto lab15;
                }
            lab43:
                $this->slice_del();
                break;
            case 2:
                $this->slice_from("i");
                break;
            case 3:
                $this->slice_del();
                break;
            case 4:
                if (!($this->eq_s_b("gu"))) {
                    $this->limit_backward = $v_31;
                    goto lab15;
                }
                $this->slice_del();
                break;
        }
        $this->limit_backward = $v_31;
    lab40:
    lab15:
        $this->cursor = $this->limit - $v_9;
        $v_32 = $this->limit - $this->cursor;
        $v_33 = $this->limit - $this->cursor;
        if ($this->find_among_b(self::A_8) === 0) {
            goto lab44;
        }
        $this->cursor = $this->limit - $v_33;
        $this->ket = $this->cursor;
        if ($this->cursor <= $this->limit_backward) {
            goto lab44;
        }
        $this->dec_cursor();
        $this->bra = $this->cursor;
        $this->slice_del();
    lab44:
        $this->cursor = $this->limit - $v_32;
        $v_34 = $this->limit - $this->cursor;
        $v_35 = 1;
        while (true) {
            if (!($this->out_grouping_b(self::G_v))) {
                goto lab46;
            }
            $v_35--;
            continue;
        lab46:
            break;
        }
        if ($v_35 > 0) {
            goto lab45;
        }
        $this->ket = $this->cursor;
        if (!($this->eq_s_b("\u{E9}"))) {
            goto lab47;
        }
        goto lab48;
    lab47:
        if (!($this->eq_s_b("\u{E8}"))) {
            goto lab45;
        }
    lab48:
        $this->bra = $this->cursor;
        $this->slice_from("e");
    lab45:
        $this->cursor = $this->limit - $v_34;
        $this->cursor = $this->limit_backward;
        $v_36 = $this->cursor;
        while (true) {
            $v_37 = $this->cursor;
            $this->bra = $this->cursor;
            $among_var = $this->find_among(self::A_1);
            $this->ket = $this->cursor;
            switch ($among_var) {
                case 1:
                    $this->slice_from("i");
                    break;
                case 2:
                    $this->slice_from("u");
                    break;
                case 3:
                    $this->slice_from("y");
                    break;
                case 4:
                    if ($this->cursor >= $this->limit) {
                        goto lab50;
                    }
                    $this->inc_cursor();
                    break;
            }
            continue;
        lab50:
            $this->cursor = $v_37;
            break;
        }
    lab49:
        $this->cursor = $v_36;
        return true;
    }
}
