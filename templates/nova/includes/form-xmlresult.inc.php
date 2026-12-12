<?php

    function formResult2Xml($result, array $formmessages = [], $tplHelper = null)
    {
        $output = '<xml>';

        // Each result field becomes an element, e.g. <username>blah</username>
        foreach ($result as $key => $value) {
            $output .= '<'.$key.'>'.htmlspecialchars((string) $value).'</'.$key.'>';
        } // foreach

        foreach ($formmessages as $formMsgType => $formMsgValues) {
            foreach ((array) $formMsgValues as $value) {
                $output .= '<'.$formMsgType.'>'.htmlspecialchars((string) $value).'</'.$formMsgType.'>';
            } // foreach
        } // foreach

        $output .= '</xml>';

        return $output;
    } // formResult2Xml
