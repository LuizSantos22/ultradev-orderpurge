<?php
class UltraDev_OrderPurge_Block_Adminhtml_Orderpurge extends Mage_Adminhtml_Block_Abstract
{
    protected function _toHtml(): string
    {
        /** @var UltraDev_OrderPurge_Helper_Data $helper */
        $helper = Mage::helper('ultradev_orderpurge');
        $esc    = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

        $raw     = (string) $this->getData('raw');
        $results = (array) $this->getData('results');
        $notes   = (array) $this->getData('notes');
        $dry     = (bool) $this->getData('dry');

        $html = '<div class="content-header"><h3 class="icon-head head-sales-order">'
              . $esc($helper->__('Excluir Pedidos (UltraDev)')) . '</h3></div>';

        // Resultado
        if ($results) {
            $html .= '<div class="entry-edit"><div class="entry-edit-head"><h4>'
                   . $esc($dry ? $helper->__('Simulação (nada foi apagado)') : $helper->__('Resultado da exclusão'))
                   . '</h4></div><fieldset>';

            foreach ($notes as $note) {
                $html .= '<p style="color:#b36b00">' . $esc($note) . '</p>';
            }

            $html .= '<table class="data" cellspacing="0" style="width:100%"><thead><tr class="headings">'
                   . '<th>' . $esc($helper->__('Pedido')) . '</th>'
                   . '<th>' . $esc($helper->__('Status')) . '</th>'
                   . '<th>' . $esc($helper->__('Linhas')) . '</th>'
                   . '</tr></thead><tbody>';

            foreach ($results as $r) {
                if (!$r['found']) {
                    $status = '<span style="color:#b36b00">' . $esc($helper->__('Não encontrado')) . '</span>';
                    $detail = '-';
                } elseif ($r['error']) {
                    $status = '<span style="color:#c00">' . $esc($helper->__('Erro')) . ': ' . $esc($r['error']) . '</span>';
                    $detail = $esc($helper->__('Rollback aplicado'));
                } else {
                    $status = '<span style="color:#2a7a2a">'
                            . $esc($dry ? $helper->__('Será excluído') : $helper->__('Excluído')) . '</span>';
                    $lines = [];
                    foreach ($r['counts'] as $table => $n) {
                        $lines[] = $esc($table) . ': ' . (int) $n;
                    }
                    $detail = implode('<br/>', $lines);
                }

                $html .= '<tr><td><strong>' . $esc($r['increment_id']) . '</strong></td>'
                       . '<td>' . $status . '</td><td>' . $detail . '</td></tr>';
            }

            $html .= '</tbody></table>';

            if (!$dry) {
                $html .= '<p style="margin-top:10px"><strong>' . $esc($helper->__('Lembrete:')) . '</strong> '
                       . $esc($helper->__('o estoque não é devolvido. Se necessário, ajuste manualmente e limpe o cache.'))
                       . '</p>';
            }

            $html .= '</fieldset></div>';
        }

        // Formulário
        $html .= '<form action="' . $esc($this->getUrl('*/*/run')) . '" method="post" id="ultradev_orderpurge_form">'
               . '<input type="hidden" name="form_key" value="' . $esc($this->getFormKey()) . '"/>'
               . '<div class="entry-edit"><div class="entry-edit-head"><h4>' . $esc($helper->__('Pedidos')) . '</h4></div><fieldset>'
               . '<p>' . $esc($helper->__('Informe os números dos pedidos (increment_id), separados por vírgula, espaço ou quebra de linha.'))
               . ' ' . $esc($helper->__('Ex.:')) . ' <code>ULT00000552, ULT00000553</code></p>'
               . '<textarea name="orders" rows="6" style="width:100%;max-width:600px" class="input-text">'
               . $esc($raw) . '</textarea>'
               . '<p style="margin-top:10px"><label><input type="checkbox" name="confirm" value="1"/> '
               . $esc($helper->__('Confirmo que fiz backup do banco e quero excluir definitivamente estes pedidos.'))
               . '</label></p>'
               . '<p style="margin-top:10px">'
               . '<button type="submit" name="mode" value="dry" class="scalable"><span><span><span>'
               . $esc($helper->__('Simular')) . '</span></span></span></button> '
               . '<button type="submit" name="mode" value="delete" class="scalable delete" '
               . 'onclick="return confirm(\'' . $esc($helper->__('Excluir DEFINITIVAMENTE os pedidos informados?')) . '\');">'
               . '<span><span><span>' . $esc($helper->__('Excluir')) . '</span></span></span></button>'
               . '</p></fieldset></div></form>';

        return $html;
    }
}
