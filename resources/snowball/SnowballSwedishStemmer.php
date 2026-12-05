<?php

namespace TinQL\Vendor\Snowball;
// Generated from swedish.sbl by Snowball 3.2.1 - https://snowballstem.org/

class SnowballSwedishStemmer extends SnowballStemmer
{
    private const A_0 = [
        ["a", -1, 1],
        ["arna", 0, 1],
        ["erna", 0, 1],
        ["heterna", 2, 1],
        ["orna", 0, 1],
        ["ad", -1, 1],
        ["e", -1, 1],
        ["ade", 6, 1],
        ["ande", 6, 1],
        ["arne", 6, 1],
        ["are", 6, 1],
        ["aste", 6, 1],
        ["en", -1, 1],
        ["anden", 12, 1],
        ["aren", 12, 1],
        ["heten", 12, 1],
        ["ern", -1, 1],
        ["ar", -1, 1],
        ["er", -1, 1],
        ["heter", 18, 1],
        ["or", -1, 1],
        ["s", -1, 2],
        ["as", 21, 1],
        ["arnas", 22, 1],
        ["ernas", 22, 1],
        ["ornas", 22, 1],
        ["es", 21, 1],
        ["ades", 26, 1],
        ["andes", 26, 1],
        ["ens", 21, 1],
        ["arens", 29, 1],
        ["hetens", 29, 1],
        ["erns", 21, 1],
        ["at", -1, 1],
        ["andet", -1, 1],
        ["het", -1, 1],
        ["ast", -1, 1]
    ];

    private const A_1 = [
        ["dd", -1, -1],
        ["gd", -1, -1],
        ["nn", -1, -1],
        ["dt", -1, -1],
        ["gt", -1, -1],
        ["kt", -1, -1],
        ["tt", -1, -1]
    ];

    private const A_2 = [
        ["ig", -1, 1],
        ["lig", 0, 1],
        ["els", -1, 1],
        ["fullt", -1, 3],
        ["l\u{F6}st", -1, 2]
    ];

    private const AS_2 = ["", "l\u{F6}s", "full"];

    private const G_v = ["a"=>true, "e"=>true, "i"=>true, "o"=>true, "u"=>true, "y"=>true, "\u{E4}"=>true, "\u{E5}"=>true, "\u{F6}"=>true];

    private const G_s_ending = ["b"=>true, "c"=>true, "d"=>true, "f"=>true, "g"=>true, "h"=>true, "j"=>true, "k"=>true, "l"=>true, "m"=>true, "n"=>true, "o"=>true, "p"=>true, "r"=>true, "t"=>true, "v"=>true, "y"=>true];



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
                    goto lab2;
                }
                $this->slice_del();
                break;
        }
    lab2:
        $this->cursor = $this->limit - $v_3;
        $v_5 = $this->limit - $this->cursor;
        if ($this->cursor < $I_p1) {
            goto lab3;
        }
        $v_6 = $this->limit_backward;
        $this->limit_backward = $I_p1;
        $v_7 = $this->limit - $this->cursor;
        if ($this->find_among_b(self::A_1) === 0) {
            $this->limit_backward = $v_6;
            goto lab3;
        }
        $this->cursor = $this->limit - $v_7;
        $this->ket = $this->cursor;
        if ($this->cursor <= $this->limit_backward) {
            $this->limit_backward = $v_6;
            goto lab3;
        }
        $this->dec_cursor();
        $this->bra = $this->cursor;
        $this->slice_del();
        $this->limit_backward = $v_6;
    lab3:
        $this->cursor = $this->limit - $v_5;
        $v_8 = $this->limit - $this->cursor;
        if ($this->cursor < $I_p1) {
            goto lab4;
        }
        $v_9 = $this->limit_backward;
        $this->limit_backward = $I_p1;
        $this->ket = $this->cursor;
        $among_var = $this->find_among_b(self::A_2);
        if (0 === $among_var) {
            $this->limit_backward = $v_9;
            goto lab4;
        }
        $this->bra = $this->cursor;
        $this->slice_from(self::AS_2[$among_var - 1]);
        $this->limit_backward = $v_9;
    lab4:
        $this->cursor = $this->limit - $v_8;
        $this->cursor = $this->limit_backward;
        return true;
    }
}
