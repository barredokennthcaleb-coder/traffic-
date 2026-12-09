<?php

namespace App\Controllers;

use CodeIgniter\Controller;

/**
 * Public legal pages. Kept database-free so they stay fast and available even
 * when the citation database is down.
 */
class LegalController extends Controller
{
    public function privacy()
    {
        return view('legal/layout', [
            'title'       => 'Privacy Policy',
            'description' => 'How the Traffic Citation and Enforcement System collects, uses, and protects personal information.',
            'content'     => view('legal/privacy'),
            'active'      => 'privacy',
        ]);
    }

    public function terms()
    {
        return view('legal/layout', [
            'title'       => 'Terms of Use',
            'description' => 'Rules for using the Traffic Citation and Enforcement System and its public citation lookup.',
            'content'     => view('legal/terms'),
            'active'      => 'terms',
        ]);
    }
}
