import { useEffect, useRef } from 'react';
import * as THREE from 'three';

export type Mes = { mes: string; gasto: number; ahorro: number };

const VIDRIO = 0x1c2a3d;
const VIDRIO_ACTIVO = 0x2f5f99;
const ARISTA = 0x4a8ad6;
const AHORRO = 0x44a282;
const DEFICIT = 0xe5566f;

/**
 * El año de Marta como una ciudad: 12 columnas de vidrio oscuro, una por mes. La altura es lo gastado y la
 * franja de arriba lo ahorrado (verde) o lo que faltó (rojo). Gira un poco con el ratón y con el scroll;
 * pasar por encima de una columna la elige.
 */
export default function Ciudad3D({
    meses,
    elegido,
    alElegir,
}: {
    meses: Mes[];
    elegido: number;
    alElegir: (i: number) => void;
}) {
    const lienzo = useRef<HTMLDivElement>(null);
    const elegidoRef = useRef(elegido);
    const alElegirRef = useRef(alElegir);
    elegidoRef.current = elegido;
    alElegirRef.current = alElegir;

    useEffect(() => {
        const caja = lienzo.current;
        if (!caja) return;
        const quieto = window.matchMedia(
            '(prefers-reduced-motion: reduce)',
        ).matches;

        const renderer = new THREE.WebGLRenderer({
            antialias: true,
            alpha: true,
            powerPreference: 'low-power',
        });
        renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
        caja.appendChild(renderer.domElement);
        renderer.domElement.style.display = 'block';

        const escena = new THREE.Scene();
        const camara = new THREE.PerspectiveCamera(32, 1, 0.1, 200);
        camara.position.set(0.6, 6.6, 18.5);
        camara.lookAt(0.6, 2.3, 0);

        escena.add(new THREE.AmbientLight(0xbfd3ff, 0.55));
        const sol = new THREE.DirectionalLight(0xffffff, 1.6);
        sol.position.set(6, 12, 8);
        escena.add(sol);
        const contra = new THREE.DirectionalLight(0x4a8ad6, 0.9);
        contra.position.set(-8, 4, -6);
        escena.add(contra);

        const ciudad = new THREE.Group();
        ciudad.position.set(0, 0, 0);
        escena.add(ciudad);

        const suelo = new THREE.GridHelper(22, 22, 0x2a2a2e, 0x1f1f23);
        suelo.position.y = -0.001;
        ciudad.add(suelo);

        const maximo = Math.max(
            ...meses.map((m) => m.gasto + Math.max(0, m.ahorro)),
            1,
        );
        const escala = 5.2 / maximo;
        const ancho = 0.74;
        const paso = 1.0;
        const columnas: THREE.Mesh[] = [];
        const alturas: number[] = [];
        const bandas: THREE.Mesh[] = [];

        meses.forEach((m, i) => {
            const x = (i - (meses.length - 1) / 2) * paso;
            const alto = Math.max(0.05, m.gasto * escala);
            const geo = new THREE.BoxGeometry(ancho, 1, ancho);
            geo.translate(0, 0.5, 0);
            const columna = new THREE.Mesh(
                geo,
                new THREE.MeshStandardMaterial({
                    color: VIDRIO,
                    metalness: 0.35,
                    roughness: 0.3,
                    transparent: true,
                    opacity: 0.92,
                }),
            );
            columna.position.set(x, 0, 0);
            columna.userData.indice = i;
            const aristas = new THREE.LineSegments(
                new THREE.EdgesGeometry(geo),
                new THREE.LineBasicMaterial({
                    color: ARISTA,
                    transparent: true,
                    opacity: 0.55,
                }),
            );
            columna.add(aristas);
            ciudad.add(columna);
            columnas.push(columna);
            alturas.push(alto);

            const franja = Math.max(0.04, Math.abs(m.ahorro) * escala);
            const geoBanda = new THREE.BoxGeometry(
                ancho * 1.001,
                1,
                ancho * 1.001,
            );
            geoBanda.translate(0, 0.5, 0);
            const banda = new THREE.Mesh(
                geoBanda,
                new THREE.MeshStandardMaterial({
                    color: m.ahorro >= 0 ? AHORRO : DEFICIT,
                    metalness: 0.2,
                    roughness: 0.45,
                    emissive: m.ahorro >= 0 ? AHORRO : DEFICIT,
                    emissiveIntensity: 0.18,
                }),
            );
            banda.position.set(x, alto, 0);
            banda.scale.y = franja;
            banda.userData.alto = franja;
            ciudad.add(banda);
            bandas.push(banda);
        });

        const medir = () => {
            const { width, height } = caja.getBoundingClientRect();
            renderer.setSize(width, height, false);
            renderer.domElement.style.width = `${width}px`;
            renderer.domElement.style.height = `${height}px`;
            camara.aspect = width / Math.max(height, 1);
            // La cámara se aleja lo justo para que quepan las 12 columnas a lo ancho y la más alta a lo alto.
            const tan = Math.tan(((camara.fov / 2) * Math.PI) / 180);
            const d = Math.max(6.8 / (tan * camara.aspect), 4.2 / tan);
            camara.position.set(0, 2.4 + d * 0.26, d);
            camara.lookAt(0, 2.4, 0);
            camara.updateProjectionMatrix();
        };
        medir();
        const observador = new ResizeObserver(medir);
        observador.observe(caja);

        // Giro suave hacia el ratón y con el scroll; elección de mes al pasar por encima.
        const objetivo = { x: 0, y: 0 };
        const raton = new THREE.Vector2(9, 9);
        const rayo = new THREE.Raycaster();
        const mover = (e: PointerEvent) => {
            const r = caja.getBoundingClientRect();
            raton.x = ((e.clientX - r.left) / r.width) * 2 - 1;
            raton.y = -((e.clientY - r.top) / r.height) * 2 + 1;
            objetivo.y = raton.x * 0.22;
            objetivo.x = -raton.y * 0.05;
        };
        const salir = () => raton.set(9, 9);
        caja.addEventListener('pointermove', mover);
        caja.addEventListener('pointerleave', salir);

        // El crecimiento va por tiempo, no por fotogramas: igual de rápido aunque el navegador vaya lento.
        const inicio = performance.now();
        let crecimiento = quieto ? 1 : 0;
        let anterior = -1;
        let marco = 0;
        const dibujar = () => {
            crecimiento = quieto
                ? 1
                : Math.min(1, (performance.now() - inicio) / 1600);
            const t = 1 - Math.pow(1 - crecimiento, 3);
            columnas.forEach((c, i) => {
                const retraso = Math.min(1, Math.max(0, t * 1.6 - i * 0.05));
                c.scale.y = alturas[i] * retraso;
                bandas[i].position.y = alturas[i] * retraso;
                bandas[i].visible = retraso > 0.95;
                const mat = c.material as THREE.MeshStandardMaterial;
                mat.color.setHex(
                    i === elegidoRef.current ? VIDRIO_ACTIVO : VIDRIO,
                );
            });

            if (raton.x < 2) {
                rayo.setFromCamera(raton, camara);
                const toque = rayo.intersectObjects(columnas, false)[0];
                const i = toque ? (toque.object.userData.indice as number) : -1;
                if (i >= 0 && i !== anterior) {
                    anterior = i;
                    alElegirRef.current(i);
                }
            }

            if (!quieto) {
                const scroll = Math.min(window.scrollY, 900) * 0.00045;
                ciudad.rotation.y +=
                    (objetivo.y - 0.18 + scroll - ciudad.rotation.y) * 0.06;
                ciudad.rotation.x += (objetivo.x - ciudad.rotation.x) * 0.06;
            } else {
                ciudad.rotation.y = -0.18;
            }
            renderer.render(escena, camara);
            marco = requestAnimationFrame(dibujar);
        };
        dibujar();

        return () => {
            cancelAnimationFrame(marco);
            observador.disconnect();
            caja.removeEventListener('pointermove', mover);
            caja.removeEventListener('pointerleave', salir);
            escena.traverse((o) => {
                if (
                    o instanceof THREE.Mesh ||
                    o instanceof THREE.LineSegments
                ) {
                    o.geometry.dispose();
                    (o.material as THREE.Material).dispose();
                }
            });
            renderer.dispose();
            renderer.domElement.remove();
        };
    }, [meses]);

    return <div ref={lienzo} className="absolute inset-0" aria-hidden="true" />;
}
