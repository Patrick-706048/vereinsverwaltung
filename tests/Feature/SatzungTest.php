<?php

namespace Tests\Feature;

use App\Models\Kuendigung;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SatzungTest extends TestCase
{
    use RefreshDatabase;

    private function eingang(string $datum, ?string $wunsch = null): Kuendigung
    {
        return new Kuendigung(['name' => 'X', 'email' => 'x@example.test', 'bestaetigt_am' => $datum.' 10:00:00', 'wunschdatum' => $wunsch]);
    }

    #[DataProvider('fristen')]
    public function test_fruehester_austritt_nach_satzung(string $eingang, string $erwartet): void
    {
        $this->assertSame($erwartet, $this->eingang($eingang)->fruehesterAustritt()->toDateString());
    }

    public static function fristen(): array
    {
        return [
            'Dezember' => ['2026-12-06', '2027-03-31'],
            'genau drei Monate vor Quartalsende' => ['2026-12-31', '2027-03-31'],
            'einen Tag zu spät' => ['2027-01-01', '2027-06-30'],
            'Ende September' => ['2026-09-30', '2026-12-31'],
            'Anfang Oktober' => ['2026-10-01', '2027-03-31'],
            'Ende November' => ['2026-11-30', '2027-03-31'],
            'Ende März' => ['2027-03-31', '2027-06-30'],
        ];
    }

    public function test_wunschdatum_nur_wenn_satzungskonform(): void
    {
        $this->assertSame('2027-06-30', $this->eingang('2026-12-06', '2027-06-30')->vorschlagAustritt()->toDateString());
        $this->assertSame('2027-03-31', $this->eingang('2026-12-06', '2027-02-15')->vorschlagAustritt()->toDateString(), 'zu früh und kein Quartalsende');
        $this->assertSame('2027-03-31', $this->eingang('2026-12-06', '2027-05-10')->vorschlagAustritt()->toDateString(), 'kein Quartalsende');
        $this->assertSame('2027-03-31', $this->eingang('2026-12-06')->vorschlagAustritt()->toDateString());
    }

    public function test_mindestalter_beim_beitritt(): void
    {
        $d = ['zeit' => Crypt::encryptString((string) (now()->timestamp - 10)), 'name' => 'Klein', 'email' => 'k@example.test', 'datenschutz' => 1, 'website' => '',
            'sorgeberechtigte_name' => 'Eltern', 'sorgeberechtigte_email' => 'e@example.test'];
        $this->post('/beitritt', $d + ['geburtsdatum' => now()->subYears(6)->toDateString()])->assertSessionHasErrors('geburtsdatum');
        $this->post('/beitritt', $d + ['geburtsdatum' => now()->subYears(7)->toDateString()])->assertSessionHasNoErrors();
    }
}
