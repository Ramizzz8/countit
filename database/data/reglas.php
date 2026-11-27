<?php

// Reglas de partida: texto que aparece en el concepto normalizado (al principio de una palabra) → categoría.
// Las palabras de 4 letras o menos tienen que aparecer enteras («BAR» no casa con «BARCO»).
return [
    'alimentacion' => ['MERCADONA', 'CARREFOUR', 'LIDL', 'ALDI', 'DIA', 'EROSKI', 'CONSUM', 'ALCAMPO', 'HIPERCOR', 'AHORRAMAS', 'BONPREU', 'GADIS', 'SUPERMERCADO', 'FRUTERIA', 'PANADERIA', 'CARNICERIA'],
    'bebidas_tabaco' => ['ESTANCO', 'TABACOS', 'VINOTECA'],
    'ropa' => ['ZARA', 'PRIMARK', 'H&M', 'DECATHLON', 'PULL&BEAR', 'BERSHKA', 'MANGO', 'STRADIVARIUS', 'KIABI'],
    'vivienda' => ['IBERDROLA', 'ENDESA', 'NATURGY', 'HOLALUZ', 'REPSOL LUZ', 'CANAL DE ISABEL', 'AGUAS DE', 'EMASESA', 'COMUNIDAD PROP', 'ALQUILER'],
    'hogar' => ['IKEA', 'LEROY MERLIN', 'AMAZON', 'BRICOMART', 'MEDIA MARKT', 'EL CORTE INGLES', 'ACTION'],
    'salud' => ['FARMACIA', 'SANITAS', 'ADESLAS', 'DENTAL', 'CLINICA', 'OPTICA', 'FISIOTERAPIA'],
    'transporte' => ['REPSOL', 'CEPSA', 'BP', 'GALP', 'SHELL', 'PLENOIL', 'BALLENOIL', 'RENFE', 'CABIFY', 'UBER', 'BOLT', 'EMT', 'METRO', 'PARKING', 'AUTOPISTA', 'TALLER', 'ITV'],
    'comunicaciones' => ['MOVISTAR', 'VODAFONE', 'ORANGE', 'DIGI', 'PEPEPHONE', 'MASMOVIL', 'LOWI', 'SIMYO', 'JAZZTEL'],
    'ocio' => ['NETFLIX', 'SPOTIFY', 'HBO', 'DISNEY', 'PRIME VIDEO', 'STEAM', 'PLAYSTATION', 'CINES', 'YELMO', 'GIMNASIO', 'BASIC FIT', 'TICKETMASTER', 'FNAC', 'CASA DEL LIBRO'],
    'educacion' => ['ACADEMIA', 'UNIVERSIDAD', 'COLEGIO', 'UDEMY', 'MATRICULA'],
    'restaurantes' => ['GLOVO', 'JUST EAT', 'UBER EATS', 'RESTAURANTE', 'CAFETERIA', 'BAR', 'TELEPIZZA', 'BURGER KING', 'MCDONALDS', 'RYANAIR', 'VUELING', 'IBERIA', 'BOOKING', 'AIRBNB', 'HOTEL'],
    'seguros' => ['MAPFRE', 'MUTUA', 'LINEA DIRECTA', 'COMISION', 'SEGURO', 'ALLIANZ', 'AXA'],
    'ingresos' => ['NOMINA', 'TRANSFERENCIA RECIBIDA', 'ABONO', 'DEVOLUCION', 'INTERESES'],
    'impuestos' => ['AEAT', 'AGENCIA TRIBUTARIA', 'IBI', 'AYUNTAMIENTO', 'DGT', 'TASA'],
    'hipoteca' => ['PRESTAMO', 'HIPOTECA', 'AMORTIZACION'],
    'ahorro' => ['MYINVESTOR', 'INDEXA', 'TRADE REPUBLIC', 'FONDO', 'BROKER'],
    'transferencias' => ['TRASPASO', 'TRANSF PROPIA', 'LIQUIDACION TARJETA'],
];
