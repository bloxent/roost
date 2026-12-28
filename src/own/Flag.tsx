import { drawn, lettersOf } from './flags';

/** A flag as large as its box. */
export default function Flag({ code }: { code: string }) {
    const shapes = drawn(code);
    const plain = shapes ? null : lettersOf(code);
    return (
        <svg viewBox='0 0 24 16' className='block size-full' aria-hidden>
            {shapes?.map(({ d, fill }, at) => <path key={at} d={d} fill={fill} />)}
            {!shapes && (
                <>
                    <rect width={24} height={16} fill={plain?.ground ?? 'var(--muted-foreground)'} />
                    <text x={12} y={12} textAnchor='middle' fontSize={11} fontWeight={700} fontFamily='Rubik, sans-serif' fill={plain?.ink ?? 'var(--card)'} direction='ltr'>
                        {code.toUpperCase()}
                    </text>
                </>
            )}
        </svg>
    );
}
