<?php

declare(strict_types=1);

namespace App\Controller;

final class DefaultController extends AppController
{
    /* Strona startowa to Odkrywaj – lista lokali z mapą. */
    public function index(): void
    {
        $this->redirect('/venues');
    }

    public function terms(): void
    {
        $this->renderInProgress($this->t('footer.terms'));
    }

    public function contact(): void
    {
        $this->renderInProgress($this->t('footer.contact'));
    }

    /* Strona z linku w stopce lub formularzu, której treść jeszcze powstaje. */
    private function renderInProgress(string $heading): void
    {
        $this->render('in-progress', [
            'pageTitle' => $heading . ' – PoGodzinach',
            'activeNav' => '',
            'heading' => $heading,
        ]);
    }

    public function notFound(): void
    {
        $this->render('not-found', [
            'pageTitle' => $this->t('error.page_not_found_title'),
        ]);
    }

    /* Znany adres wywołany inną metodą HTTP, np. GET /logout albo PUT /login (Security Bingo A2): 405 i nagłówek Allow
       z metodami, które ten adres obsługuje. */
    public function methodNotAllowed(array $allowedMethods): void
    {
        header('Allow: ' . implode(', ', $allowedMethods));
        $this->renderError(405, $this->t('error.method_title'), $this->t('error.method'));
    }

    public function serverError(): void
    {
        // Bez konta w nagłówku: błąd mógł wynikać z awarii bazy, więc ta strona nie może jej odpytywać.
        $this->renderError(500, $this->t('error.server_title'), $this->t('error.server'), ['currentUser' => null]);
    }
}
