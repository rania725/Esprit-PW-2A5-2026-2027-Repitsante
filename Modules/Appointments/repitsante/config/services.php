<?php
/**
 * config/services.php
 * Liste provisoire des services (démonstration).
 * À remplacer par la table "services" du module "Hôpitaux et services"
 * (clé étrangère creneau.id_service) quand ce module sera intégré.
 */
const SERVICES = [
    1 => 'Analyses (laboratoire)',
    2 => 'Radiologie',
    3 => 'Consultation',
];

function serviceLabel(int $id): string
{
    return SERVICES[$id] ?? ('Service #' . $id);
}
