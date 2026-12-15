<?php

declare(strict_types=1);

namespace CinnabarSkinFix;

use pocketmine\event\Listener;
use pocketmine\event\server\DataPacketSendEvent;
use pocketmine\network\mcpe\protocol\PlayerListPacket;
use pocketmine\network\mcpe\protocol\PlayerSkinPacket;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\network\mcpe\protocol\types\skin\SkinData;
use pocketmine\plugin\PluginBase;
use Ramsey\Uuid\UuidInterface;

final class Main extends PluginBase implements Listener{
	protected function onEnable() : void{
		$this->getServer()->getPluginManager()->registerEvents($this, $this);
	}

	public function onDataPacketSend(DataPacketSendEvent $event) : void{
		$protocolConstant = ProtocolInfo::class . "::PROTOCOL_1_21_0";
		$targets = $event->getTargets();
		if(!defined($protocolConstant) || count($targets) === 0){
			return;
		}
		$minimumProtocol = constant($protocolConstant);
		$target = reset($targets);
		if($target === false || $target->getProtocolId() >= $minimumProtocol){
			return;
		}

		foreach($event->getPackets() as $packet){
			if($packet instanceof PlayerListPacket){
				foreach($packet->getEntries() as $entry){
					if($entry->type === PlayerListPacket::TYPE_ADD){
						$this->preserveSourceTrustFlag($entry->uuid, $entry->skinData);
					}
				}
			}elseif($packet instanceof PlayerSkinPacket){
				$this->preserveSourceTrustFlag($packet->uuid, $packet->skin);
			}
		}
	}

	private function preserveSourceTrustFlag(UuidInterface $uuid, SkinData $skin) : void{
		$source = $this->getServer()->getPlayerByUUID($uuid);
		$protocolConstant = ProtocolInfo::class . "::PROTOCOL_1_21_0";
		if($source === null || !defined($protocolConstant) || $source->getNetworkSession()->getProtocolId() < constant($protocolConstant)){
			return;
		}
		if(($source->getPlayerInfo()->getExtraData()["TrustedSkin"] ?? null) === false){
			if(method_exists($skin, "setVerified")){
				$skin->setVerified(false);
			}elseif(method_exists($skin, "setTrustedSkinFlag")){
				$skin->setTrustedSkinFlag(SkinData::TRUSTED_SKIN_FALSE);
			}
		}
	}

}
