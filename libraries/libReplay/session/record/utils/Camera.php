<?php

declare(strict_types=1);


namespace libReplay\session\record\utils;


use InvalidArgumentException;
use NetherGames\NGEssentials\NGEssentials;
use NetherGames\NGEssentials\player\PlayerData;
use pocketmine\entity\Location;
use pocketmine\network\mcpe\NetworkSession;
use pocketmine\player\Player;
use pocketmine\player\PlayerInfo;
use pocketmine\Server;
use pocketmine\world\ChunkListenerNoOpTrait;
use pocketmine\world\format\Chunk;
use Throwable;

class Camera extends Player
{
    public function __construct(Server $server, NetworkSession $session, PlayerInfo $playerInfo, Location $spawnLocation)
    {
        parent::__construct($server, $session, $playerInfo, true, $spawnLocation, null);

        $world = $spawnLocation->getWorld();
        $world->unregisterChunkLoader($this->chunkLoader, $spawnLocation->getFloorX() >> 4, $spawnLocation->getFloorZ() >> 4);
        $this->usedChunks = [];

        $spawnLocation->getWorld()->removeEntity($this);
    }

    public function canSee(Player $player): bool
    {
        try {
            if (NGEssentials::getInstance()->getPlayerData()->getBool($player, PlayerData::TRACK)) {
                return false;
            }
        } catch (Throwable) {
        }

        return parent::canSee($player);
    }

    public function sendSpawnPacket(Player $player): void
    {

    }

    protected function onDispose(): void
    {
        try {
            parent::onDispose();
        } catch (InvalidArgumentException) {
            // Camera removes itself from the world in __construct(), so World::removeEntity()
            // throws when GC disposes it while the world is still loaded.
        }
    }

    use ChunkListenerNoOpTrait {
        onChunkUnloaded as private;
    }

    public function onChunkUnloaded(int $chunkX, int $chunkZ, Chunk $chunk): void
    {
        $this->getWorld()->unregisterChunkListener($this, $chunkX, $chunkZ);
    }

    public function getFilmroll(): Filmroll
    {
        /** @var Filmroll $filmroll */
        $filmroll = $this->getNetworkSession();

        return $filmroll;
    }

    public function hasReceivedChunk(int $chunkX, int $chunkZ): bool
    {
        return true;
    }
}