import { useState } from 'react';
import { Button, ButtonGroup } from '@/components/ui';
import { GettingStartedCards } from './GettingStartedCards';
import { GettingStartedPieces } from './GettingStartedPieces';
import { Section } from './Section';

/**
 * The School Admin's "Getting started" card, and the pieces it is built
 * from.
 *
 * Its motion plays only when a card first appears, so Play puts every card
 * on the page back and plays it again, and Still puts them back finished,
 * the way someone who has asked for less motion sees them.
 */
export function GettingStartedSection() {
    const [playing, setPlaying] = useState(true);
    const [round, setRound] = useState(0);

    const show = (motion: boolean) => {
        setPlaying(motion);
        setRound((current) => current + 1);
    };

    return (
        <Section
            id="getting-started"
            title="Getting started"
            description="What a School Admin has left to set up before opening day, at the top of their dashboard: numbered steps, the one to do now in its own panel, then a banner when all are done."
        >
            <div className="flex flex-wrap items-center gap-3">
                <ButtonGroup>
                    <Button
                        variant={playing ? 'primary' : 'secondary'}
                        aria-pressed={playing}
                        onClick={() => show(true)}
                    >
                        Play
                    </Button>
                    <Button
                        variant={playing ? 'secondary' : 'primary'}
                        aria-pressed={!playing}
                        onClick={() => show(false)}
                    >
                        Still
                    </Button>
                </ButtonGroup>
                <p className="text-muted-foreground text-xs">
                    Play shows every card below again and runs its motion from the start. Still shows
                    them finished.
                </p>
            </div>

            <GettingStartedPieces key={`pieces-${round}`} playing={playing} />
            <GettingStartedCards key={`cards-${round}`} playing={playing} />
        </Section>
    );
}
