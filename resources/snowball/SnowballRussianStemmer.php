<?php

namespace TinQL\Vendor\Snowball;
// Generated from russian.sbl by Snowball 3.2.1 - https://snowballstem.org/

class SnowballRussianStemmer extends SnowballStemmer
{
    private const A_0 = [
        ["\u{432}\u{448}\u{438}\u{441}\u{44C}", -1, 1],
        ["\u{44B}\u{432}\u{448}\u{438}\u{441}\u{44C}", 0, 2],
        ["\u{438}\u{432}\u{448}\u{438}\u{441}\u{44C}", 0, 2],
        ["\u{432}", -1, 1],
        ["\u{44B}\u{432}", 3, 2],
        ["\u{438}\u{432}", 3, 2],
        ["\u{432}\u{448}\u{438}", -1, 1],
        ["\u{44B}\u{432}\u{448}\u{438}", 6, 2],
        ["\u{438}\u{432}\u{448}\u{438}", 6, 2]
    ];

    private const A_1 = [
        ["\u{435}\u{43C}\u{443}", -1, 1],
        ["\u{43E}\u{43C}\u{443}", -1, 1],
        ["\u{44B}\u{445}", -1, 1],
        ["\u{438}\u{445}", -1, 1],
        ["\u{443}\u{44E}", -1, 1],
        ["\u{44E}\u{44E}", -1, 1],
        ["\u{435}\u{44E}", -1, 1],
        ["\u{43E}\u{44E}", -1, 1],
        ["\u{44F}\u{44F}", -1, 1],
        ["\u{430}\u{44F}", -1, 1],
        ["\u{44B}\u{435}", -1, 1],
        ["\u{435}\u{435}", -1, 1],
        ["\u{438}\u{435}", -1, 1],
        ["\u{43E}\u{435}", -1, 1],
        ["\u{44B}\u{43C}\u{438}", -1, 1],
        ["\u{438}\u{43C}\u{438}", -1, 1],
        ["\u{44B}\u{439}", -1, 1],
        ["\u{435}\u{439}", -1, 1],
        ["\u{438}\u{439}", -1, 1],
        ["\u{43E}\u{439}", -1, 1],
        ["\u{44B}\u{43C}", -1, 1],
        ["\u{435}\u{43C}", -1, 1],
        ["\u{438}\u{43C}", -1, 1],
        ["\u{43E}\u{43C}", -1, 1],
        ["\u{435}\u{433}\u{43E}", -1, 1],
        ["\u{43E}\u{433}\u{43E}", -1, 1]
    ];

    private const A_2 = [
        ["\u{432}\u{448}", -1, 1],
        ["\u{44B}\u{432}\u{448}", 0, 2],
        ["\u{438}\u{432}\u{448}", 0, 2],
        ["\u{449}", -1, 1],
        ["\u{44E}\u{449}", 3, 1],
        ["\u{443}\u{44E}\u{449}", 4, 2],
        ["\u{435}\u{43C}", -1, 1],
        ["\u{43D}\u{43D}", -1, 1]
    ];

    private const A_3 = [
        ["\u{441}\u{44C}", -1, 1],
        ["\u{441}\u{44F}", -1, 1]
    ];

    private const A_4 = [
        ["\u{44B}\u{442}", -1, 2],
        ["\u{44E}\u{442}", -1, 1],
        ["\u{443}\u{44E}\u{442}", 1, 2],
        ["\u{44F}\u{442}", -1, 2],
        ["\u{435}\u{442}", -1, 1],
        ["\u{443}\u{435}\u{442}", 4, 2],
        ["\u{438}\u{442}", -1, 2],
        ["\u{43D}\u{44B}", -1, 1],
        ["\u{435}\u{43D}\u{44B}", 7, 2],
        ["\u{442}\u{44C}", -1, 1],
        ["\u{44B}\u{442}\u{44C}", 9, 2],
        ["\u{438}\u{442}\u{44C}", 9, 2],
        ["\u{435}\u{448}\u{44C}", -1, 1],
        ["\u{438}\u{448}\u{44C}", -1, 2],
        ["\u{44E}", -1, 2],
        ["\u{443}\u{44E}", 14, 2],
        ["\u{43B}\u{430}", -1, 1],
        ["\u{44B}\u{43B}\u{430}", 16, 2],
        ["\u{438}\u{43B}\u{430}", 16, 2],
        ["\u{43D}\u{430}", -1, 1],
        ["\u{435}\u{43D}\u{430}", 19, 2],
        ["\u{435}\u{442}\u{435}", -1, 1],
        ["\u{438}\u{442}\u{435}", -1, 2],
        ["\u{439}\u{442}\u{435}", -1, 1],
        ["\u{443}\u{439}\u{442}\u{435}", 23, 2],
        ["\u{435}\u{439}\u{442}\u{435}", 23, 2],
        ["\u{43B}\u{438}", -1, 1],
        ["\u{44B}\u{43B}\u{438}", 26, 2],
        ["\u{438}\u{43B}\u{438}", 26, 2],
        ["\u{439}", -1, 1],
        ["\u{443}\u{439}", 29, 2],
        ["\u{435}\u{439}", 29, 2],
        ["\u{43B}", -1, 1],
        ["\u{44B}\u{43B}", 32, 2],
        ["\u{438}\u{43B}", 32, 2],
        ["\u{44B}\u{43C}", -1, 2],
        ["\u{435}\u{43C}", -1, 1],
        ["\u{438}\u{43C}", -1, 2],
        ["\u{43D}", -1, 1],
        ["\u{435}\u{43D}", 38, 2],
        ["\u{43B}\u{43E}", -1, 1],
        ["\u{44B}\u{43B}\u{43E}", 40, 2],
        ["\u{438}\u{43B}\u{43E}", 40, 2],
        ["\u{43D}\u{43E}", -1, 1],
        ["\u{435}\u{43D}\u{43E}", 43, 2],
        ["\u{43D}\u{43D}\u{43E}", 43, 1]
    ];

    private const A_5 = [
        ["\u{443}", -1, 1],
        ["\u{44F}\u{445}", -1, 1],
        ["\u{438}\u{44F}\u{445}", 1, 1],
        ["\u{430}\u{445}", -1, 1],
        ["\u{44B}", -1, 1],
        ["\u{44C}", -1, 1],
        ["\u{44E}", -1, 1],
        ["\u{44C}\u{44E}", 6, 1],
        ["\u{438}\u{44E}", 6, 1],
        ["\u{44F}", -1, 1],
        ["\u{44C}\u{44F}", 9, 1],
        ["\u{438}\u{44F}", 9, 1],
        ["\u{430}", -1, 1],
        ["\u{435}\u{432}", -1, 1],
        ["\u{43E}\u{432}", -1, 1],
        ["\u{435}", -1, 1],
        ["\u{44C}\u{435}", 15, 1],
        ["\u{438}\u{435}", 15, 1],
        ["\u{438}", -1, 1],
        ["\u{435}\u{438}", 18, 1],
        ["\u{438}\u{438}", 18, 1],
        ["\u{44F}\u{43C}\u{438}", 18, 1],
        ["\u{438}\u{44F}\u{43C}\u{438}", 21, 1],
        ["\u{430}\u{43C}\u{438}", 18, 1],
        ["\u{439}", -1, 1],
        ["\u{435}\u{439}", 24, 1],
        ["\u{438}\u{435}\u{439}", 25, 1],
        ["\u{438}\u{439}", 24, 1],
        ["\u{43E}\u{439}", 24, 1],
        ["\u{44F}\u{43C}", -1, 1],
        ["\u{438}\u{44F}\u{43C}", 29, 1],
        ["\u{430}\u{43C}", -1, 1],
        ["\u{435}\u{43C}", -1, 1],
        ["\u{438}\u{435}\u{43C}", 32, 1],
        ["\u{43E}\u{43C}", -1, 1],
        ["\u{43E}", -1, 1]
    ];

    private const A_6 = [
        ["\u{43E}\u{441}\u{442}", -1, 1],
        ["\u{43E}\u{441}\u{442}\u{44C}", -1, 1]
    ];

    private const A_7 = [
        ["\u{435}\u{439}\u{448}", -1, 1],
        ["\u{44C}", -1, 3],
        ["\u{435}\u{439}\u{448}\u{435}", -1, 1],
        ["\u{43D}", -1, 2]
    ];

    private const G_v = ["\u{430}"=>true, "\u{435}"=>true, "\u{438}"=>true, "\u{43E}"=>true, "\u{443}"=>true, "\u{44B}"=>true, "\u{44D}"=>true, "\u{44E}"=>true, "\u{44F}"=>true];



    public function stem(): bool
    {
        $I_pV = $this->limit;
        $I_p2 = $this->limit;
        $v_1 = $this->cursor;
        if (!$this->go_out_grouping(self::G_v)) {
            goto lab1;
        }
        $this->inc_cursor();
        $I_pV = $this->cursor;
        if (!$this->go_in_grouping(self::G_v)) {
            goto lab1;
        }
        $this->inc_cursor();
        if (!$this->go_out_grouping(self::G_v)) {
            goto lab1;
        }
        $this->inc_cursor();
        if (!$this->go_in_grouping(self::G_v)) {
            goto lab1;
        }
        $this->inc_cursor();
        $I_p2 = $this->cursor;
    lab1:
        $this->cursor = $v_1;
    lab0:
        $this->limit_backward = $this->cursor;
        $this->cursor = $this->limit;
        if ($this->cursor < $I_pV) {
            return false;
        }
        $v_2 = $this->limit_backward;
        $this->limit_backward = $I_pV;
        $v_3 = $this->limit - $this->cursor;
        $v_4 = $this->limit - $this->cursor;
        $this->ket = $this->cursor;
        $among_var = $this->find_among_b(self::A_0);
        if (0 === $among_var) {
            goto lab3;
        }
        $this->bra = $this->cursor;
        switch ($among_var) {
            case 1:
                if (!($this->eq_s_b("\u{430}"))) {
                    goto lab4;
                }
                goto lab5;
            lab4:
                if (!($this->eq_s_b("\u{44F}"))) {
                    goto lab3;
                }
            lab5:
                $this->slice_del();
                break;
            case 2:
                $this->slice_del();
                break;
        }
        goto lab6;
    lab3:
        $this->cursor = $this->limit - $v_4;
        $v_5 = $this->limit - $this->cursor;
        $this->ket = $this->cursor;
        if ($this->find_among_b(self::A_3) === 0) {
            $this->cursor = $this->limit - $v_5;
            goto lab7;
        }
        $this->bra = $this->cursor;
        $this->slice_del();
    lab7:
        $v_6 = $this->limit - $this->cursor;
        $this->ket = $this->cursor;
        if ($this->find_among_b(self::A_1) === 0) {
            goto lab8;
        }
        $this->bra = $this->cursor;
        $this->slice_del();
        $v_7 = $this->limit - $this->cursor;
        $this->ket = $this->cursor;
        $among_var = $this->find_among_b(self::A_2);
        if (0 === $among_var) {
            $this->cursor = $this->limit - $v_7;
            goto lab9;
        }
        $this->bra = $this->cursor;
        switch ($among_var) {
            case 1:
                if (!($this->eq_s_b("\u{430}"))) {
                    goto lab10;
                }
                goto lab11;
            lab10:
                if (!($this->eq_s_b("\u{44F}"))) {
                    $this->cursor = $this->limit - $v_7;
                    goto lab9;
                }
            lab11:
                $this->slice_del();
                break;
            case 2:
                $this->slice_del();
                break;
        }
    lab9:
        goto lab12;
    lab8:
        $this->cursor = $this->limit - $v_6;
        $this->ket = $this->cursor;
        $among_var = $this->find_among_b(self::A_4);
        if (0 === $among_var) {
            goto lab13;
        }
        $this->bra = $this->cursor;
        switch ($among_var) {
            case 1:
                if (!($this->eq_s_b("\u{430}"))) {
                    goto lab14;
                }
                goto lab15;
            lab14:
                if (!($this->eq_s_b("\u{44F}"))) {
                    goto lab13;
                }
            lab15:
                $this->slice_del();
                break;
            case 2:
                $this->slice_del();
                break;
        }
        goto lab12;
    lab13:
        $this->cursor = $this->limit - $v_6;
        $this->ket = $this->cursor;
        if ($this->find_among_b(self::A_5) === 0) {
            goto lab2;
        }
        $this->bra = $this->cursor;
        $this->slice_del();
    lab12:
    lab6:
    lab2:
        $this->cursor = $this->limit - $v_3;
        $v_8 = $this->limit - $this->cursor;
        $this->ket = $this->cursor;
        if (!($this->eq_s_b("\u{438}"))) {
            $this->cursor = $this->limit - $v_8;
            goto lab16;
        }
        $this->bra = $this->cursor;
        $this->slice_del();
    lab16:
        $v_9 = $this->limit - $this->cursor;
        $this->ket = $this->cursor;
        if ($this->find_among_b(self::A_6) === 0) {
            goto lab17;
        }
        $this->bra = $this->cursor;
        if ($I_p2 > $this->cursor) {
            goto lab17;
        }
        $this->slice_del();
    lab17:
        $this->cursor = $this->limit - $v_9;
        $v_10 = $this->limit - $this->cursor;
        $this->ket = $this->cursor;
        $among_var = $this->find_among_b(self::A_7);
        if (0 === $among_var) {
            goto lab18;
        }
        $this->bra = $this->cursor;
        switch ($among_var) {
            case 1:
                $this->slice_del();
                $this->ket = $this->cursor;
                if (!($this->eq_s_b("\u{43D}"))) {
                    goto lab18;
                }
                $this->bra = $this->cursor;
                if (!($this->eq_s_b("\u{43D}"))) {
                    goto lab18;
                }
                $this->slice_del();
                break;
            case 2:
                if (!($this->eq_s_b("\u{43D}"))) {
                    goto lab18;
                }
                $this->slice_del();
                break;
            case 3:
                $this->slice_del();
                break;
        }
    lab18:
        $this->cursor = $this->limit - $v_10;
        $this->limit_backward = $v_2;
        $this->cursor = $this->limit_backward;
        return true;
    }
}
