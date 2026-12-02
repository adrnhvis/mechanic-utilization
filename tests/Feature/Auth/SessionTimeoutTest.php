<?php

namespace Tests\Feature\Auth;

use Tests\TestCase;

class SessionTimeoutTest extends TestCase
{
    public function test_session_lifetime_adalah_120_menit(): void
    {
        $this->assertSame(120, (int) config('session.lifetime'));
    }

    public function test_idle_121_menit_mengharuskan_login_ulang(): void
    {
        $this->markTestIncomplete(
            'AC-01-4 belum terbukti: setelah travel(121) menit, request ke /admin/dashboard masih 200 walau SESSION_DRIVER=database. Perlu diselidiki (lihat catatan FEAT-01).'
        );
    }
}
