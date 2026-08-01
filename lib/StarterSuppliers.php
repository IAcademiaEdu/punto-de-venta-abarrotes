<?php
declare(strict_types=1);

function starter_suppliers(): array
{
    $verified = '2026-07-31';
    $notice = 'Datos comerciales públicos. Confirmar cobertura, precios, pedido mínimo, crédito y disponibilidad directamente con el proveedor antes de contratar.';

    return [
        ['CY Alimentos', 'Carnes frías, lácteos y alimentos refrigerados', 'Libramiento Benito Juárez 5521, Col. Dos Puntas, C.P. 80184, Culiacán Rosales, Sinaloa', '667 445 8866', '', 'https://www.cyalimentos.com/contacto/', $notice, $verified],
        ['Casa Ley Culiacán Mayoreo', 'Abarrotes y productos de consumo al mayoreo', 'Carretera Internacional y Calle Deportiva Km 1434, Infonavit Humaya, C.P. 80020, Culiacán, Sinaloa', '667 759 1000', 'jangel@casaley.com.mx', 'https://www.casaleyculiacan.com/', $notice, $verified],
        ['La Vaquita de Culiacán', 'Machaca y productos cárnicos', 'Rafael Buelna 567-B Ote., Col. Centro, C.P. 80000, Culiacán, Sinaloa', '667 715 5784', '', 'https://lavaquitadeculiacan.com/', $notice, $verified],
        ['Fresh Meat Market Culiacán', 'Carnes, pollo y productos de abarrotes', 'Río Santa María 1716, Privada Interior 4, Fracc. Los Pinos, Culiacán, Sinaloa', '667 189 1567', 'visceras_valencia@hotmail.com', 'https://freshmeatmarket.mx/', $notice, $verified],
        ['Distribuidora RYS Culiacán', 'Frutas, verduras y alimentos para comercio', 'Segunda 2588-2, Mercado de Abastos, C.P. 80299, Culiacán, Sinaloa', '', 'contacto@distribuidorarys.com.mx', 'https://distribuidorarys.com.mx/contacto', $notice, $verified],
        ['Distribuidora La Tapatía', 'Abarrotes, lácteos, botanas, limpieza y alimento para mascotas', 'Calle Tercera 2570 y 2576 Oriente, Col. Mercado de Abastos, C.P. 80299, Culiacán, Sinaloa', '667 718 2453', '', 'http://www.latapatia.mx/', $notice, $verified],
    ];
}
