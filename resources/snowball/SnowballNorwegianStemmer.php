<?php

namespace TinQL\Vendor\Snowball;
// Generated from norwegian.sbl by Snowball 3.2.1 - https://snowballstem.org/

class SnowballNorwegianStemmer extends SnowballStemmer
{
    private const A_0 = [
        ["a", -1, 1],
        ["e", -1, 1],
        ["ede", 1, 1],
        ["ande", 1, 1],
        ["ende", 1, 1],
        ["ane", 1, 1],
        ["ene", 1, 1],
        ["hetene", 6, 1],
        ["erte", 1, 3],
        ["en", -1, 1],
        ["heten", 9, 1],
        ["ar", -1, 1],
        ["er", -1, 1],
        ["heter", 12, 1],
        ["s", -1, 2],
        ["as", 14, 1],
        ["es", 14, 1],
        ["edes", 16, 1],
        ["endes", 16, 1],
        ["enes", 16, 1],
        ["hetenes", 19, 1],
        ["ens", 14, 1],
        ["hetens", 21, 1],
        ["ers", 14, 1],
        ["ets", 14, 1],
        ["et", -1, 1],
        ["het", 25, 1],
        ["ert", -1, 3],
        ["ast", -1, 1]
    ];

    private const A_1 = [
        ["dt", -1, -1],
        ["vt", -1, -1]
    ];

    private const A_2 = [
        ["leg", -1, 1],
        ["eleg", 0, 1],
        ["ig", -1, 1],
        ["eig", 2, 1],
        ["lig", 2, 1],
        ["elig", 4, 1],
        ["els", -1, 1],
        ["lov", -1, 1],
        ["elov", 7, 1],
        ["slov", 7, 1],
        ["hetslov", 9, 1]
    ];

    private const G_v = ["a"=>true, "e"=>true, "i"=>true, "o"=>true, "u"=>true, "y"=>true, "\u{E5}"=>true, "\u{E6}"=>true, "\u{F8}"=>true];

    private const G_s_ending = ["b"=>true, "c"=>true, "d"=>true, "f"=>true, "g"=>true, "h"=>true, "j"=>true, "l"=>true, "m"=>true, "n"=>true, "o"=>true, "p"=>true, "r"=>true, "t"=>true, "v"=>true, "y"=>true, "z"=>true];



    public function stem(): bool
    {
        $v_1 = $this->cursor;
        $I_p1 = $this->limit;
        $v_2 = $this->cursor;
        if (!$this->hop(3)) {
            goto lab0;
        }
        $I_x = $this->cursor;
        $this->cursor = $v_2;
        if (!$this->go_out_grouping(self::G_v)) {
            goto lab0;
        }
        if (!$this->go_in_grouping(self::G_v)) {
            goto lab0;
        }
        $this->inc_cursor();
        $I_p1 = $this->cursor;
        if ($I_p1 >= $I_x) {
            goto lab1;
        }
        $I_p1 = $I_x;
    lab1:
    lab0:
        $this->cursor = $v_1;
        $this->limit_backward = $this->cursor;
        $this->cursor = $this->limit;
        $v_3 = $this->limit - $this->cursor;
        if ($this->cursor < $I_p1) {
            goto lab2;
        }
        $v_4 = $this->limit_backward;
        $this->limit_backward = $I_p1;
        $this->ket = $this->cursor;
        $among_var = $this->find_among_b(self::A_0);
        if (0 === $among_var) {
            $this->limit_backward = $v_4;
            goto lab2;
        }
        $this->bra = $this->cursor;
        $this->limit_backward = $v_4;
        switch ($among_var) {
            case 1:
                $this->slice_del();
                break;
            case 2:
                if (!($this->in_grouping_b(self::G_s_ending))) {
                    goto lab3;
                }
                goto lab4;
            lab3:
                if (!($this->eq_s_b("k"))) {
                    goto lab2;
                }
                if (!($this->out_grouping_b(self::G_v))) {
                    goto lab2;
                }
            lab4:
                $this->slice_del();
                break;
            case 3:
                $this->slice_from("er");
                break;
        }
    lab2:
        $this->cursor = $this->limit - $v_3;
        $v_5 = $this->limit - $this->cursor;
        $v_6 = $this->limit - $this->cursor;
        if ($this->cursor < $I_p1) {
            goto lab5;
        }
        $v_7 = $this->limit_backward;
        $this->limit_backward = $I_p1;
        $this->ket = $this->cursor;
        if ($this->find_among_b(self::A_1) === 0) {
            $this->limit_backward = $v_7;
            goto lab5;
        }
        $this->bra = $this->cursor;
        $this->limit_backward = $v_7;
        $this->cursor = $this->limit - $v_6;
        if ($this->cursor <= $this->limit_backward) {
            goto lab5;
        }
        $this->dec_cursor();
        $this->bra = $this->cursor;
        $this->slice_del();
    lab5:
        $this->cursor = $this->limit - $v_5;
        $v_8 = $this->limit - $this->cursor;
        if ($this->cursor < $I_p1) {
            goto lab6;
        }
        $v_9 = $this->limit_backward;
        $this->limit_backward = $I_p1;
        $this->ket = $this->cursor;
        if ($this->find_among_b(self::A_2) === 0) {
            $this->limit_backward = $v_9;
            goto lab6;
        }
        $this->bra = $this->cursor;
        $this->limit_backward = $v_9;
        $this->slice_del();
    lab6:
        $this->cursor = $this->limit - $v_8;
        $this->cursor = $this->limit_backward;
        return true;
    }
}
