<?php
class UltraDev_OrderPurge_Adminhtml_Ultradev_OrderpurgeController extends Mage_Adminhtml_Controller_Action
{
    protected function _isAllowed(): bool
    {
        return Mage::helper('ultradev_orderpurge')->isAllowed();
    }

    protected function _initAction(): self
    {
        $this->loadLayout()->_setActiveMenu('sales/ultradev_orderpurge');
        return $this;
    }

    protected function _renderPage(string $raw = '', array $results = [], bool $dry = true, array $notes = []): void
    {
        $block = $this->getLayout()
            ->createBlock('ultradev_orderpurge/adminhtml_orderpurge')
            ->setData([
                'raw'     => $raw,
                'results' => $results,
                'dry'     => $dry,
                'notes'   => $notes,
            ]);

        $this->_initAction()->_addContent($block)->renderLayout();
    }

    public function indexAction(): void
    {
        $this->_renderPage();
    }

    public function runAction(): void
    {
        $session = Mage::getSingleton('adminhtml/session');
        $helper  = Mage::helper('ultradev_orderpurge');

        if (!$this->getRequest()->isPost() || !$this->_validateFormKey()) {
            $this->_redirect('*/*/');
            return;
        }

        $raw  = (string) $this->getRequest()->getPost('orders', '');
        $dry  = $this->getRequest()->getPost('mode') !== 'delete';

        $parsed = $helper->parseOrderNumbers($raw);
        $ids    = $parsed['ids'];
        $notes  = [];
        foreach ($parsed['invalid'] as $bad) {
            $notes[] = $helper->__('Ignorado (formato inválido): %s', $bad);
        }

        if (!$ids) {
            $session->addError($helper->__('Informe ao menos um número de pedido.'));
            $this->_redirect('*/*/');
            return;
        }

        if (count($ids) > $helper::MAX_ORDERS) {
            $session->addError($helper->__('Máximo de %d pedidos por vez.', $helper::MAX_ORDERS));
            $this->_redirect('*/*/');
            return;
        }

        if (!$dry && !$this->getRequest()->getPost('confirm')) {
            $session->addError($helper->__('Marque a caixa de confirmação para excluir.'));
            $this->_renderPage($raw);
            return;
        }

        /** @var UltraDev_OrderPurge_Model_Purger $purger */
        $purger  = Mage::getModel('ultradev_orderpurge/purger');
        $results = [];
        foreach ($ids as $incrementId) {
            $results[] = $purger->process($incrementId, $dry);
        }

        $this->_renderPage($raw, $results, $dry, $notes);
    }
}
