<?php

declare(strict_types=1);

namespace Kkkonrad\PickupPoint\Api;

/**
 * Zapis wybranego punktu odbioru na adresie dostawy koszyka.
 *
 * Interfejs jest współdzielony przez standardowy checkout Magento oraz (docelowo)
 * Kkkonrad_Fastcheckout, dzięki czemu logika zapisu punktu jest jedna.
 */
interface PickupPointManagementInterface
{
    /**
     * Zapis punktu dla zalogowanego klienta (koszyk z sesji).
     *
     * @param string $code Kod punktu (np. InPost ADA01N, ORLEN 106088).
     * @param string $type Identyfikator przewoźnika/typu punktu (np. inpost, orlen).
     * @param string $name Nazwa/adres punktu do wyświetlenia.
     * @param string|null $data Surowy obiekt punktu z mapy (JSON) – opcjonalnie.
     * @return bool
     */
    public function saveMine(string $code, string $type, string $name, ?string $data = null): bool;

    /**
     * Zapis punktu dla gościa.
     *
     * @param string $cartId Zamaskowany identyfikator koszyka gościa.
     * @param string $code
     * @param string $type
     * @param string $name
     * @param string|null $data
     * @return bool
     */
    public function saveForGuest(
        string $cartId,
        string $code,
        string $type,
        string $name,
        ?string $data = null
    ): bool;
}
